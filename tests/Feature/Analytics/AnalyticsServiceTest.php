<?php

declare(strict_types=1);

namespace Tests\Feature\Analytics;

use App\Models\User;
use App\Modules\Analytics\Services\AnalyticsService;
use App\Modules\Analytics\Services\DateRange;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Покрывает задачу 17.2 — AnalyticsService и DateRange (Requirement 17).
 *
 * Тесты разбиты на четыре группы:
 *  1) DateRange — валидация входного диапазона (Requirements 17.6, 17.7).
 *  2) Пустая БД — все четыре отчёта возвращают нули и `no_data = true` (17.8).
 *  3) С заполненными данными — счётчики и суммы соответствуют seed (17.1–17.4).
 *  4) Кэширование — повторный вызов в окне TTL не обращается к БД (17.5).
 */
final class AnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    private AnalyticsService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AnalyticsService();

        // Все тесты работают в детерминированном «сегодня» — фиксируем now().
        // Это упрощает проверку диапазонов «не в будущем».
        Carbon::setTestNow(Carbon::create(2026, 5, 10, 12, 0, 0));

        // Чистим кэш на старте каждого теста, чтобы предыдущие прогоны
        // не оставляли отравленных значений (CACHE_STORE=array, но в рамках
        // одного процесса phpunit состояние сохраняется между методами).
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // =====================================================================
    // 1) DateRange — валидация
    // =====================================================================

    public function test_date_range_rejects_from_after_to(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DateRange(
            Carbon::create(2026, 5, 10),
            Carbon::create(2026, 5, 9),
        );
    }

    public function test_date_range_rejects_future_to(): void
    {
        $this->expectException(InvalidArgumentException::class);

        // today = 2026-05-10 (см. setUp); to на день позже.
        new DateRange(
            Carbon::create(2026, 5, 1),
            Carbon::create(2026, 5, 11),
        );
    }

    public function test_date_range_rejects_future_from(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DateRange(
            Carbon::create(2026, 5, 11),
            Carbon::create(2026, 5, 11),
        );
    }

    public function test_date_range_rejects_duration_over_365_days(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DateRange(
            Carbon::create(2025, 5, 9),  // 366 дней до 2026-05-10
            Carbon::create(2026, 5, 10),
        );
    }

    public function test_date_range_accepts_exactly_365_days(): void
    {
        $r = new DateRange(
            Carbon::create(2025, 5, 10),
            Carbon::create(2026, 5, 10),
        );

        $this->assertSame(365, $r->durationDays());
    }

    public function test_date_range_normalizes_boundaries_to_full_days(): void
    {
        $r = new DateRange(
            Carbon::create(2026, 5, 1, 15, 30, 0),
            Carbon::create(2026, 5, 9, 8, 12, 0),
        );

        $this->assertSame('2026-05-01 00:00:00', $r->from->toDateTimeString());
        $this->assertSame('2026-05-09 23:59:59', $r->to->toDateTimeString());
    }

    public function test_date_range_cache_key_is_stable(): void
    {
        $r = new DateRange(
            Carbon::create(2026, 5, 1),
            Carbon::create(2026, 5, 9),
        );

        $this->assertSame('2026-05-01.2026-05-09', $r->cacheKey());
    }

    // =====================================================================
    // 2) Пустая БД → нули + no_data = true
    // =====================================================================

    public function test_sales_on_empty_db_returns_no_data(): void
    {
        $range = $this->makeRange();

        $report = $this->service->sales($range, AnalyticsService::GROUP_DAY);

        $this->assertSame([], $report['rows']);
        $this->assertTrue($report['no_data']);
    }

    public function test_traffic_on_empty_db_returns_zeros_and_no_data(): void
    {
        $range = $this->makeRange();

        $report = $this->service->traffic($range);

        $this->assertSame(0, $report['unique_visitors']);
        $this->assertSame(0, $report['page_views']);
        $this->assertSame(0.0, $report['avg_session_seconds']);
        $this->assertTrue($report['no_data']);
    }

    public function test_user_activity_on_empty_db_returns_zeros_and_no_data(): void
    {
        $range = $this->makeRange();

        $report = $this->service->userActivity($range);

        $this->assertSame(0, $report['registrations']);
        $this->assertSame(0, $report['logins']);
        $this->assertSame(0, $report['cart_adds']);
        $this->assertTrue($report['no_data']);
    }

    public function test_conversion_on_empty_db_returns_zeros_and_no_data(): void
    {
        $range = $this->makeRange();

        $report = $this->service->conversion($range);

        $this->assertSame(0, $report['cart_visits']);
        $this->assertSame(0, $report['checkouts_started']);
        $this->assertSame(0, $report['orders_placed']);
        $this->assertSame(0, $report['orders_paid']);
        $this->assertTrue($report['no_data']);
    }

    public function test_sales_rejects_invalid_group_by(): void
    {
        $range = $this->makeRange();
        $this->expectException(InvalidArgumentException::class);

        $this->service->sales($range, 'foobar');
    }

    // =====================================================================
    // 3) С данными — корректность счётчиков и сумм
    // =====================================================================

    public function test_sales_grouped_by_day_aggregates_revenue_and_orders(): void
    {
        $range = $this->makeRange();

        // Создаём два заказа в один день и один — в другой; один отменённый
        // не должен учитываться (Requirement 17.1).
        $this->seedOrder('2026-05-05 10:00:00', 'new', [
            ['line_total' => '100.00', 'name' => 'P-A'],
            ['line_total' => '200.00', 'name' => 'P-B'],
        ]); // 2026-05-05: revenue 300.00, orders=1

        $this->seedOrder('2026-05-05 14:00:00', 'completed', [
            ['line_total' => '50.00', 'name' => 'P-A'],
        ]); // 2026-05-05: revenue +50.00, orders=2 в сумме за день

        $this->seedOrder('2026-05-06 09:00:00', 'processing', [
            ['line_total' => '75.50', 'name' => 'P-A'],
        ]); // 2026-05-06: revenue 75.50, orders=1

        $this->seedOrder('2026-05-06 11:00:00', 'cancelled', [
            ['line_total' => '999.99', 'name' => 'P-A'],
        ]); // отменён — НЕ учитывается

        $report = $this->service->sales($range, AnalyticsService::GROUP_DAY);

        $this->assertFalse($report['no_data']);
        $byLabel = $this->indexByLabel($report['rows']);

        $this->assertArrayHasKey('2026-05-05', $byLabel);
        $this->assertSame('350.00', $byLabel['2026-05-05']['revenue']);
        $this->assertSame(2, $byLabel['2026-05-05']['orders_count']);

        $this->assertArrayHasKey('2026-05-06', $byLabel);
        $this->assertSame('75.50', $byLabel['2026-05-06']['revenue']);
        $this->assertSame(1, $byLabel['2026-05-06']['orders_count']);
    }

    public function test_sales_grouped_by_product_uses_name_snapshot(): void
    {
        $range = $this->makeRange();

        $this->seedOrder('2026-05-05 10:00:00', 'new', [
            ['line_total' => '100.00', 'name' => 'Смеситель A'],
            ['line_total' => '50.00',  'name' => 'Смеситель B'],
        ]);
        $this->seedOrder('2026-05-06 10:00:00', 'completed', [
            ['line_total' => '200.00', 'name' => 'Смеситель A'],
        ]);

        $report = $this->service->sales($range, AnalyticsService::GROUP_PRODUCT);

        $byLabel = $this->indexByLabel($report['rows']);
        $this->assertSame('300.00', $byLabel['Смеситель A']['revenue']);
        $this->assertSame(2, $byLabel['Смеситель A']['orders_count']);
        $this->assertSame('50.00', $byLabel['Смеситель B']['revenue']);
        $this->assertSame(1, $byLabel['Смеситель B']['orders_count']);
    }

    public function test_sales_grouped_by_category_joins_products(): void
    {
        $range = $this->makeRange();

        $cat1 = Category::factory()->create(['name' => 'CatA']);
        $cat2 = Category::factory()->create(['name' => 'CatB']);
        $p1 = Product::factory()->inCategory($cat1)->create();
        $p2 = Product::factory()->inCategory($cat2)->create();

        $this->seedOrder('2026-05-05 10:00:00', 'new', [
            ['line_total' => '100.00', 'name' => 'X', 'product_id' => $p1->id],
            ['line_total' => '300.00', 'name' => 'Y', 'product_id' => $p2->id],
        ]);
        $this->seedOrder('2026-05-06 10:00:00', 'completed', [
            ['line_total' => '50.00', 'name' => 'Z', 'product_id' => $p1->id],
        ]);

        $report = $this->service->sales($range, AnalyticsService::GROUP_CATEGORY);

        $byLabel = $this->indexByLabel($report['rows']);
        $this->assertSame('150.00', $byLabel['CatA']['revenue']);
        $this->assertSame(2, $byLabel['CatA']['orders_count']);
        $this->assertSame('300.00', $byLabel['CatB']['revenue']);
        $this->assertSame(1, $byLabel['CatB']['orders_count']);
    }

    public function test_sales_excludes_orders_outside_range(): void
    {
        $range = new DateRange(
            Carbon::create(2026, 5, 5),
            Carbon::create(2026, 5, 6),
        );

        $this->seedOrder('2026-05-04 23:30:00', 'new', [['line_total' => '999.00', 'name' => 'X']]);
        $this->seedOrder('2026-05-05 12:00:00', 'new', [['line_total' => '111.00', 'name' => 'X']]);
        $this->seedOrder('2026-05-07 00:30:00', 'new', [['line_total' => '888.00', 'name' => 'X']]);

        $report = $this->service->sales($range, AnalyticsService::GROUP_DAY);

        // Только заказ 2026-05-05 попадает в диапазон.
        $this->assertCount(1, $report['rows']);
        $this->assertSame('111.00', $report['rows'][0]['revenue']);
    }

    public function test_traffic_counts_unique_visitors_and_page_views(): void
    {
        $range = $this->makeRange();

        // Сессия A: два просмотра, длительность 60 секунд.
        $this->seedPageView('/', 'sess-A', '2026-05-05 10:00:00');
        $this->seedPageView('/catalog', 'sess-A', '2026-05-05 10:01:00');

        // Сессия B: один просмотр, длительность 0.
        $this->seedPageView('/', 'sess-B', '2026-05-05 11:00:00');

        // Сессия C: два просмотра, длительность 30 секунд.
        $this->seedPageView('/', 'sess-C', '2026-05-06 09:00:00');
        $this->seedPageView('/about', 'sess-C', '2026-05-06 09:00:30');

        $report = $this->service->traffic($range);

        $this->assertSame(3, $report['unique_visitors']);
        $this->assertSame(5, $report['page_views']);
        // (60 + 0 + 30) / 3 = 30.00 секунд
        $this->assertSame(30.0, $report['avg_session_seconds']);
        $this->assertFalse($report['no_data']);
    }

    public function test_traffic_excludes_views_outside_range(): void
    {
        $range = new DateRange(
            Carbon::create(2026, 5, 5),
            Carbon::create(2026, 5, 5),
        );

        $this->seedPageView('/', 'sess-A', '2026-05-04 23:59:59');
        $this->seedPageView('/', 'sess-B', '2026-05-05 12:00:00');
        $this->seedPageView('/', 'sess-C', '2026-05-06 00:00:01');

        $report = $this->service->traffic($range);

        $this->assertSame(1, $report['unique_visitors']);
        $this->assertSame(1, $report['page_views']);
    }

    public function test_user_activity_counts_registrations_logins_and_cart_adds(): void
    {
        $range = $this->makeRange();

        // 3 регистрации — пользователи с created_at в диапазоне.
        for ($i = 0; $i < 3; $i++) {
            User::factory()->create([
                'created_at' => Carbon::create(2026, 5, 5, 10 + $i),
            ]);
        }
        // Один пользователь зарегистрирован вне диапазона — не учитывается.
        User::factory()->create(['created_at' => Carbon::create(2026, 4, 1)]);

        // 4 успешных логина и 2 неуспешных.
        DB::table('login_attempts')->insert([
            ['ip' => '1.1.1.1', 'email' => 'a@x', 'success' => true,  'attempted_at' => '2026-05-05 12:00:00'],
            ['ip' => '1.1.1.1', 'email' => 'a@x', 'success' => true,  'attempted_at' => '2026-05-05 12:01:00'],
            ['ip' => '1.1.1.1', 'email' => 'a@x', 'success' => true,  'attempted_at' => '2026-05-06 09:00:00'],
            ['ip' => '1.1.1.1', 'email' => 'a@x', 'success' => true,  'attempted_at' => '2026-05-07 09:00:00'],
            ['ip' => '1.1.1.1', 'email' => 'a@x', 'success' => false, 'attempted_at' => '2026-05-05 12:00:00'],
            ['ip' => '1.1.1.1', 'email' => 'a@x', 'success' => false, 'attempted_at' => '2026-05-05 12:00:00'],
            // Вне диапазона — не учитывается.
            ['ip' => '1.1.1.1', 'email' => 'a@x', 'success' => true, 'attempted_at' => '2026-04-01 12:00:00'],
        ]);

        // 2 добавления в корзину в диапазоне + 1 вне диапазона.
        $cart = $this->makeCart();
        $product = $this->makeProduct();
        DB::table('cart_items')->insert([
            ['cart_id' => $cart->id, 'product_id' => $product->id, 'qty' => 1, 'unit_price_snapshot' => '10.00', 'created_at' => '2026-05-05 12:00:00', 'updated_at' => '2026-05-05 12:00:00'],
        ]);
        // Используем разные товары, потому что (cart_id, product_id) уникален.
        $product2 = $this->makeProduct();
        DB::table('cart_items')->insert([
            ['cart_id' => $cart->id, 'product_id' => $product2->id, 'qty' => 2, 'unit_price_snapshot' => '20.00', 'created_at' => '2026-05-06 12:00:00', 'updated_at' => '2026-05-06 12:00:00'],
        ]);
        $product3 = $this->makeProduct();
        DB::table('cart_items')->insert([
            ['cart_id' => $cart->id, 'product_id' => $product3->id, 'qty' => 1, 'unit_price_snapshot' => '30.00', 'created_at' => '2026-04-01 12:00:00', 'updated_at' => '2026-04-01 12:00:00'],
        ]);

        $report = $this->service->userActivity($range);

        $this->assertSame(3, $report['registrations']);
        $this->assertSame(4, $report['logins']);
        $this->assertSame(2, $report['cart_adds']);
        $this->assertFalse($report['no_data']);
    }

    public function test_conversion_counts_cart_visits_checkouts_orders_and_paid(): void
    {
        $range = $this->makeRange();

        // 3 захода в корзину (path LIKE '/cart%') и 2 на checkout.
        $this->seedPageView('/cart', 's1', '2026-05-05 10:00:00');
        $this->seedPageView('/cart/items', 's1', '2026-05-05 10:01:00');
        $this->seedPageView('/cart', 's2', '2026-05-06 09:00:00');
        $this->seedPageView('/catalog', 's3', '2026-05-05 12:00:00'); // не cart
        $this->seedPageView('/checkout', 's1', '2026-05-05 10:02:00');
        $this->seedPageView('/checkout/payment', 's1', '2026-05-05 10:03:00');

        // 4 заказа, из них 3 «оплачено» (processing/shipped/completed) и 1 cancelled.
        $this->seedOrder('2026-05-05 10:05:00', 'processing', [['line_total' => '10.00', 'name' => 'X']]);
        $this->seedOrder('2026-05-05 10:06:00', 'shipped',    [['line_total' => '10.00', 'name' => 'X']]);
        $this->seedOrder('2026-05-06 11:00:00', 'completed',  [['line_total' => '10.00', 'name' => 'X']]);
        $this->seedOrder('2026-05-06 12:00:00', 'cancelled',  [['line_total' => '10.00', 'name' => 'X']]);
        $this->seedOrder('2026-05-06 13:00:00', 'new',        [['line_total' => '10.00', 'name' => 'X']]);

        $report = $this->service->conversion($range);

        $this->assertSame(3, $report['cart_visits']);
        $this->assertSame(2, $report['checkouts_started']);
        $this->assertSame(5, $report['orders_placed']);
        $this->assertSame(3, $report['orders_paid']);
        $this->assertFalse($report['no_data']);
    }

    // =====================================================================
    // 4) Кэширование — повторный вызов не идёт в БД
    // =====================================================================

    public function test_sales_caches_result_within_ttl(): void
    {
        $range = $this->makeRange();
        $this->seedOrder('2026-05-05 10:00:00', 'new', [['line_total' => '50.00', 'name' => 'X']]);

        // Первый вызов — заполняет кэш.
        DB::flushQueryLog();
        DB::enableQueryLog();
        $first = $this->service->sales($range, AnalyticsService::GROUP_DAY);
        $firstQueryCount = count(DB::getQueryLog());
        $this->assertGreaterThan(0, $firstQueryCount, 'Первый вызов должен попасть в БД.');

        // Второй вызов в окне TTL — должен прийти из кэша без запросов
        // в `orders`/`order_items`.
        DB::flushQueryLog();
        $second = $this->service->sales($range, AnalyticsService::GROUP_DAY);
        $cachedQueries = collect(DB::getQueryLog())
            ->reject(fn (array $q) => str_contains((string) $q['query'], 'cache'))
            ->all();

        $this->assertSame($first, $second);
        $this->assertCount(
            0,
            $cachedQueries,
            'Повторный вызов не должен запрашивать таблицы аналитики (orders/order_items).'
        );

        DB::disableQueryLog();
    }

    public function test_traffic_caches_result_within_ttl(): void
    {
        $range = $this->makeRange();
        $this->seedPageView('/', 'sess', '2026-05-05 10:00:00');

        $first = $this->service->traffic($range);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $second = $this->service->traffic($range);
        $queries = collect(DB::getQueryLog())
            ->reject(fn (array $q) => str_contains((string) $q['query'], 'cache'))
            ->all();
        DB::disableQueryLog();

        $this->assertSame($first, $second);
        $this->assertCount(0, $queries, 'Повторный вызов traffic должен прийти из кэша.');
    }

    public function test_userActivity_caches_result_within_ttl(): void
    {
        $range = $this->makeRange();

        $first = $this->service->userActivity($range);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $second = $this->service->userActivity($range);
        $queries = collect(DB::getQueryLog())
            ->reject(fn (array $q) => str_contains((string) $q['query'], 'cache'))
            ->all();
        DB::disableQueryLog();

        $this->assertSame($first, $second);
        $this->assertCount(0, $queries);
    }

    public function test_conversion_caches_result_within_ttl(): void
    {
        $range = $this->makeRange();

        $first = $this->service->conversion($range);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $second = $this->service->conversion($range);
        $queries = collect(DB::getQueryLog())
            ->reject(fn (array $q) => str_contains((string) $q['query'], 'cache'))
            ->all();
        DB::disableQueryLog();

        $this->assertSame($first, $second);
        $this->assertCount(0, $queries);
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function makeRange(): DateRange
    {
        // Стандартный диапазон для большинства тестов: 5 дней до today.
        return new DateRange(
            Carbon::create(2026, 5, 5),
            Carbon::create(2026, 5, 9),
        );
    }

    /**
     * Seed заказа с позициями. Не привязан к реальным товарам по умолчанию
     * (используем `product_id` параметр, если нужно тестировать категорию).
     *
     * @param  list<array{line_total: string, name: string, product_id?: int}>  $items
     */
    private function seedOrder(string $placedAt, string $status, array $items): int
    {
        $subtotal = '0.00';
        foreach ($items as $i) {
            $subtotal = bcadd($subtotal, $i['line_total'], 2);
        }

        $orderId = DB::table('orders')->insertGetId([
            'number'         => substr(str_replace('-', '', $placedAt), 0, 8) . '-' . str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT),
            'user_id'        => null,
            'full_name'      => 'Test Buyer',
            'email'          => 'buyer@test',
            'phone'          => '+79991234567',
            'address'        => 'Address',
            'payment_method' => 'online',
            'comment'        => null,
            'subtotal'       => $subtotal,
            'total'          => $subtotal,
            'status'         => $status,
            'placed_at'      => $placedAt,
            'created_at'     => $placedAt,
            'updated_at'     => $placedAt,
        ]);

        foreach ($items as $i) {
            $productId = $i['product_id'] ?? $this->makeProduct()->id;
            $unitPrice = $i['line_total']; // qty=1 в seed по умолчанию
            DB::table('order_items')->insert([
                'order_id'      => $orderId,
                'product_id'    => $productId,
                'name_snapshot' => $i['name'],
                'sku_snapshot'  => 'SKU-X',
                'qty'           => 1,
                'unit_price'    => $unitPrice,
                'line_total'    => $i['line_total'],
                'created_at'    => $placedAt,
                'updated_at'    => $placedAt,
            ]);
        }

        return $orderId;
    }

    private function seedPageView(string $path, string $sessionId, string $viewedAt): void
    {
        DB::table('page_views')->insert([
            'path'       => $path,
            'user_id'    => null,
            'ip_hash'    => str_repeat('a', 64),
            'session_id' => $sessionId,
            'viewed_at'  => $viewedAt,
        ]);
    }

    private function makeProduct(): Product
    {
        $category = Category::factory()->create();

        return Product::factory()->inCategory($category)->create();
    }

    private function makeCart(): Cart
    {
        return Cart::create(['user_id' => null, 'session_id' => 'sess-' . uniqid()]);
    }

    /**
     * @param  list<array{label: string, revenue: string, orders_count: int}>  $rows
     * @return array<string, array{label: string, revenue: string, orders_count: int}>
     */
    private function indexByLabel(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[$row['label']] = $row;
        }

        return $out;
    }
}
