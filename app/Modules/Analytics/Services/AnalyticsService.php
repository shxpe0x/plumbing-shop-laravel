<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * AnalyticsService — отчёты по продажам, посещаемости, активности пользователей
 * и конверсии для Admin_Panel (Requirement 17).
 *
 * Архитектура:
 *  - все 4 метода исполняют одну агрегатную SQL через `DB::table(...)->selectRaw`
 *    и `whereBetween` по индексированной колонке (Requirement 17.5 — ≤10 сек
 *    при диапазоне ≤365 дней);
 *  - результат каждого метода кэшируется на 5 минут по ключу, включающему
 *    диапазон и параметр группировки — повторный запрос в окне TTL не идёт в БД;
 *  - при отсутствии данных каждый метод возвращает структуру с нулями и явным
 *    флагом `no_data => true` (Requirement 17.8).
 *
 * Источник данных:
 *  - sales       → orders + order_items (заказы со статусом ≠ 'cancelled');
 *  - traffic     → page_views;
 *  - userActivity → users.created_at + login_attempts.success + cart_items.created_at;
 *  - conversion  → page_views (cart/checkout) + orders (placed/paid).
 *
 * Validates (через тесты Feature/Analytics/AnalyticsServiceTest):
 *  - Property 59 (17.2 traffic), 60 (17.3 activity), 61 (17.4 conversion),
 *    62 (17.1 sales), 63 (17.6/17.7 валидация в DateRange), 64 (17.8 пустой период).
 */
final class AnalyticsService
{
    /** TTL кэша отчётов в секундах (5 минут — Requirement 17.5). */
    public const CACHE_TTL_SECONDS = 300;

    /** Допустимые группировки для отчёта продаж (Requirement 17.1). */
    public const GROUP_PRODUCT  = 'product';
    public const GROUP_CATEGORY = 'category';
    public const GROUP_DAY      = 'day';
    public const GROUP_WEEK     = 'week';
    public const GROUP_MONTH    = 'month';

    /** @var list<string> */
    public const SALES_GROUPS = [
        self::GROUP_PRODUCT,
        self::GROUP_CATEGORY,
        self::GROUP_DAY,
        self::GROUP_WEEK,
        self::GROUP_MONTH,
    ];

    /**
     * Статусы заказов, считающиеся «оплаченными» (Requirement 17.4).
     *
     * `processing|shipped|delivered|completed` означает, что оплата принята
     * (для `online`) или зафиксирована факт оплаты при получении.
     *
     * @var list<string>
     */
    public const PAID_STATUSES = ['processing', 'shipped', 'delivered', 'completed'];

    // ---- Sales (Requirement 17.1) -----------------------------------------

    /**
     * Отчёт по продажам с группировкой.
     *
     * @return array{rows: list<array{label: string, revenue: string, orders_count: int}>, no_data: bool}
     */
    public function sales(DateRange $range, string $groupBy): array
    {
        if (! in_array($groupBy, self::SALES_GROUPS, true)) {
            throw new InvalidArgumentException(sprintf(
                'Недопустимая группировка "%s". Допустимые: %s',
                $groupBy,
                implode(', ', self::SALES_GROUPS),
            ));
        }

        $key = sprintf('analytics.sales.%s.%s', $range->cacheKey(), $groupBy);

        return Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($range, $groupBy): array {
            $rows = $this->querySales($range, $groupBy);

            return [
                'rows'    => $rows,
                'no_data' => $rows === [],
            ];
        });
    }

    /**
     * Один агрегатный SQL: orders ⨝ order_items, фильтр по диапазону placed_at
     * и статусу ≠ cancelled, группировка по выбранному измерению.
     *
     * @return list<array{label: string, revenue: string, orders_count: int}>
     */
    private function querySales(DateRange $range, string $groupBy): array
    {
        // Базовый запрос с join: orders ⨝ order_items.
        // whereBetween по orders.placed_at — основная индексированная колонка.
        $base = DB::table('orders')
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->whereBetween('orders.placed_at', [$range->from, $range->to])
            ->where('orders.status', '<>', 'cancelled');

        $driver = DB::connection()->getDriverName();

        // Выражение для извлечения «label» в зависимости от группировки.
        // Используем driver-aware date-функции, чтобы тесты на sqlite и боевая
        // среда на mysql работали одинаково.
        [$labelExpr, $joinClosure] = match ($groupBy) {
            self::GROUP_PRODUCT  => [
                new Expression('order_items.name_snapshot'),
                null,
            ],
            self::GROUP_CATEGORY => [
                // Для категорий нужен дополнительный join с products → categories.
                new Expression('categories.name'),
                function ($q): void {
                    $q->join('products', 'products.id', '=', 'order_items.product_id')
                      ->join('categories', 'categories.id', '=', 'products.category_id');
                },
            ],
            self::GROUP_DAY   => [
                $this->dateFormatExpr($driver, 'orders.placed_at', 'day'),
                null,
            ],
            self::GROUP_WEEK  => [
                $this->dateFormatExpr($driver, 'orders.placed_at', 'week'),
                null,
            ],
            self::GROUP_MONTH => [
                $this->dateFormatExpr($driver, 'orders.placed_at', 'month'),
                null,
            ],
        };

        if ($joinClosure !== null) {
            $joinClosure($base);
        }

        $rows = $base
            ->selectRaw(
                $this->wrapAsLabel($labelExpr) .
                ', SUM(order_items.line_total) AS revenue' .
                ', COUNT(DISTINCT orders.id) AS orders_count'
            )
            ->groupBy($labelExpr)
            ->orderBy('label')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            // Нормализуем числовые значения, чтобы потребитель отчёта не зависел
            // от различий приведения типов между mysql и sqlite драйверами.
            $result[] = [
                'label'        => (string) $row->label,
                'revenue'      => $this->formatMoney($row->revenue),
                'orders_count' => (int) $row->orders_count,
            ];
        }

        return $result;
    }

    // ---- Traffic (Requirement 17.2) ---------------------------------------

    /**
     * @return array{unique_visitors: int, page_views: int, avg_session_seconds: float, no_data: bool}
     */
    public function traffic(DateRange $range): array
    {
        $key = sprintf('analytics.traffic.%s', $range->cacheKey());

        return Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($range): array {
            // Один агрегатный SQL: считаем pageViews и uniqueVisitors одним
            // запросом через COUNT(*) и COUNT(DISTINCT session_id).
            $main = DB::table('page_views')
                ->whereBetween('viewed_at', [$range->from, $range->to])
                ->selectRaw('COUNT(*) AS page_views, COUNT(DISTINCT session_id) AS unique_visitors')
                ->first();

            $pageViews = (int) ($main->page_views ?? 0);
            $unique    = (int) ($main->unique_visitors ?? 0);

            // Средняя длительность сессии: для каждой session_id считаем
            // (max(viewed_at) - min(viewed_at)) и усредняем.
            // Один SQL через подзапрос, чтобы не вытягивать сырые события в PHP.
            $driver = DB::connection()->getDriverName();
            $diffExpr = $this->datetimeDiffSecondsExpr($driver, 'MAX(viewed_at)', 'MIN(viewed_at)');

            $sub = DB::table('page_views')
                ->whereBetween('viewed_at', [$range->from, $range->to])
                ->groupBy('session_id')
                ->selectRaw($diffExpr . ' AS session_seconds');

            $avg = DB::query()
                ->fromSub($sub, 's')
                ->selectRaw('AVG(session_seconds) AS avg_seconds')
                ->value('avg_seconds');

            $avgSeconds = $avg === null ? 0.0 : (float) $avg;

            return [
                'unique_visitors'     => $unique,
                'page_views'          => $pageViews,
                'avg_session_seconds' => round($avgSeconds, 2),
                'no_data'             => $pageViews === 0 && $unique === 0,
            ];
        });
    }

    // ---- User activity (Requirement 17.3) ---------------------------------

    /**
     * @return array{registrations: int, logins: int, cart_adds: int, no_data: bool}
     */
    public function userActivity(DateRange $range): array
    {
        $key = sprintf('analytics.userActivity.%s', $range->cacheKey());

        return Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($range): array {
            // Каждый счётчик — самостоятельный агрегатный SQL по индексированной
            // колонке. Объединять источники UNION-ом нецелесообразно: индексы
            // разные, а данных мало (один scalar на источник).
            $registrations = (int) DB::table('users')
                ->whereBetween('created_at', [$range->from, $range->to])
                ->count();

            $logins = (int) DB::table('login_attempts')
                ->whereBetween('attempted_at', [$range->from, $range->to])
                ->where('success', true)
                ->count();

            $cartAdds = (int) DB::table('cart_items')
                ->whereBetween('created_at', [$range->from, $range->to])
                ->count();

            return [
                'registrations' => $registrations,
                'logins'        => $logins,
                'cart_adds'     => $cartAdds,
                'no_data'       => $registrations === 0 && $logins === 0 && $cartAdds === 0,
            ];
        });
    }

    // ---- Conversion (Requirement 17.4) ------------------------------------

    /**
     * @return array{cart_visits: int, checkouts_started: int, orders_placed: int, orders_paid: int, no_data: bool}
     */
    public function conversion(DateRange $range): array
    {
        $key = sprintf('analytics.conversion.%s', $range->cacheKey());

        return Cache::remember($key, self::CACHE_TTL_SECONDS, function () use ($range): array {
            $cartVisits = (int) DB::table('page_views')
                ->whereBetween('viewed_at', [$range->from, $range->to])
                ->where('path', 'like', '/cart%')
                ->count();

            $checkoutsStarted = (int) DB::table('page_views')
                ->whereBetween('viewed_at', [$range->from, $range->to])
                ->where('path', 'like', '/checkout%')
                ->count();

            $ordersPlaced = (int) DB::table('orders')
                ->whereBetween('placed_at', [$range->from, $range->to])
                ->count();

            $ordersPaid = (int) DB::table('orders')
                ->whereBetween('placed_at', [$range->from, $range->to])
                ->whereIn('status', self::PAID_STATUSES)
                ->count();

            return [
                'cart_visits'        => $cartVisits,
                'checkouts_started'  => $checkoutsStarted,
                'orders_placed'      => $ordersPlaced,
                'orders_paid'        => $ordersPaid,
                'no_data'            => $cartVisits === 0
                    && $checkoutsStarted === 0
                    && $ordersPlaced === 0
                    && $ordersPaid === 0,
            ];
        });
    }

    // ---- Helpers ----------------------------------------------------------

    /**
     * Driver-aware выражение «дата как строка» для группировки по day/week/month.
     */
    private function dateFormatExpr(string $driver, string $column, string $unit): Expression
    {
        if ($driver === 'sqlite') {
            // strftime в sqlite принимает Y-m-d / Y-W / Y-m шаблоны.
            $format = match ($unit) {
                'day'   => '%Y-%m-%d',
                // %W в sqlite — номер недели (00..53). Строка вида YYYY-Www
                // даёт корректную сортировку и читаемый label.
                'week'  => '%Y-W%W',
                'month' => '%Y-%m',
            };

            return new Expression(sprintf("strftime('%s', %s)", $format, $column));
        }

        // mysql: DATE_FORMAT — основной путь, проверенный на боевой среде.
        $format = match ($unit) {
            'day'   => '%Y-%m-%d',
            'week'  => '%Y-W%v', // ISO-week
            'month' => '%Y-%m',
        };

        return new Expression(sprintf("DATE_FORMAT(%s, '%s')", $column, $format));
    }

    /**
     * Driver-aware выражение «разница двух TIMESTAMP в секундах».
     */
    private function datetimeDiffSecondsExpr(string $driver, string $maxExpr, string $minExpr): string
    {
        if ($driver === 'sqlite') {
            // strftime('%s', ...) → unix timestamp; разность даёт секунды.
            return sprintf(
                "(CAST(strftime('%%s', %s) AS INTEGER) - CAST(strftime('%%s', %s) AS INTEGER))",
                $maxExpr,
                $minExpr,
            );
        }

        // mysql: TIMESTAMPDIFF(SECOND, min, max) — встроенная функция.
        return sprintf('TIMESTAMPDIFF(SECOND, %s, %s)', $minExpr, $maxExpr);
    }

    /**
     * Оборачивает выражение метки результирующим псевдонимом `label`,
     * корректно превращая Expression в SQL-фрагмент.
     */
    private function wrapAsLabel(Expression $expr): string
    {
        return $expr->getValue(DB::connection()->getQueryGrammar()) . ' AS label';
    }

    /**
     * Нормализует SUM-возврат к строке формата DECIMAL(_,2).
     * NULL → '0.00' (когда нет ни одной строки в группе после агрегации,
     * этот случай не возникает, но defensive-преобразование не вредит).
     */
    private function formatMoney(mixed $raw): string
    {
        if ($raw === null) {
            return '0.00';
        }

        return number_format((float) $raw, 2, '.', '');
    }
}
