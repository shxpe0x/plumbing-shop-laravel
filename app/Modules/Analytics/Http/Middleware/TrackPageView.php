<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Middleware;

use App\Modules\Analytics\Jobs\RecordPageView;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware трекинга просмотров публичных страниц Storefront.
 *
 * Записывает в таблицу page_views асинхронно (после отправки ответа клиенту),
 * чтобы не увеличивать time-to-first-byte (Requirement 17.2, 22.1).
 *
 * Требования к данным:
 *  - path        — путь запроса без query-string (≤500 символов).
 *  - user_id     — id Registered_User или NULL для Guest.
 *  - ip_hash     — sha256(ip + app.key); сырой IP не сохраняется (GDPR-friendly).
 *  - session_id  — id сессии (одинаковый id связывает все просмотры посетителя
 *                  для расчёта уникальных посетителей и среднего времени).
 *  - viewed_at   — момент входа в middleware (фиксируется до handle()).
 *
 * Не учитываются:
 *  - не-GET запросы (POST/PUT/PATCH/DELETE/OPTIONS) — это действия, а не просмотры;
 *  - служебные/админские маршруты (admin, api, livewire, debugbar, build, storage,
 *    sanctum, health-check) — они не отражают пользовательскую посещаемость;
 *  - ответы со статусом ≥400 — ошибочные запросы не считаются просмотром страницы.
 */
final class TrackPageView
{
    /**
     * Префиксы путей, которые не учитываются в посещаемости Storefront.
     *
     * @var array<int, string>
     */
    private const SKIP_PREFIXES = [
        'admin',
        'api',
        '_debugbar',
        '_ignition',
        'livewire',
        'build',
        'storage',
        'sanctum',
        'telescope',
        'horizon',
        'up', // health-check эндпоинт
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $shouldTrack = $this->shouldTrack($request);

        // Снимок данных запроса фиксируется до выполнения $next, потому что
        // session/ip/user могут измениться позднее (logout, regenerate и т.п.).
        $snapshot = $shouldTrack ? $this->captureSnapshot($request) : null;

        /** @var Response $response */
        $response = $next($request);

        if ($snapshot !== null && $this->isTrackableResponse($response)) {
            // afterResponse() гарантирует, что ответ уже отправлен клиенту,
            // и только затем выполняется запись в БД — пользователь не ждёт I/O.
            Bus::dispatchAfterResponse(new RecordPageView(
                path:      $snapshot['path'],
                userId:    $snapshot['user_id'],
                ipHash:    $snapshot['ip_hash'],
                sessionId: $snapshot['session_id'],
                viewedAt:  $snapshot['viewed_at'],
            ));
        }

        return $response;
    }

    /**
     * Решение о трекинге запроса: только GET к публичным маршрутам Storefront.
     */
    private function shouldTrack(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        // Trim leading slash для сопоставления с SKIP_PREFIXES.
        $path = ltrim($request->path(), '/');

        foreach (self::SKIP_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Учитываем только успешные/редиректные ответы (HTTP 2xx и 3xx).
     * Ошибки (4xx/5xx) не считаются просмотром страницы.
     */
    private function isTrackableResponse(Response $response): bool
    {
        $status = $response->getStatusCode();

        return $status >= 200 && $status < 400;
    }

    /**
     * Зафиксировать данные запроса для последующей асинхронной записи.
     *
     * @return array{
     *     path: string,
     *     user_id: int|null,
     *     ip_hash: string,
     *     session_id: string,
     *     viewed_at: \Illuminate\Support\Carbon,
     * }
     */
    private function captureSnapshot(Request $request): array
    {
        // path() не содержит query-string и leading slash; нормализуем к '/'.
        $path = '/' . ltrim($request->path(), '/');

        // Колонка path в БД — VARCHAR(500); защищаем от длинных URI.
        if (mb_strlen($path) > 500) {
            $path = mb_substr($path, 0, 500);
        }

        return [
            'path'       => $path,
            'user_id'    => $request->user()?->id,
            'ip_hash'    => $this->hashIp((string) $request->ip()),
            'session_id' => $this->resolveSessionId($request),
            'viewed_at'  => now(),
        ];
    }

    /**
     * Соль из APP_KEY делает обратное восстановление IP из хеша вычислительно
     * нецелесообразным, при этом запросы с одного IP остаются группируемыми.
     */
    private function hashIp(string $ip): string
    {
        return hash('sha256', $ip . (string) config('app.key'));
    }

    /**
     * Получаем стабильный идентификатор сессии. Если по какой-то причине
     * сессия недоступна — возвращаем хеш IP+UA как фолбэк (распространённый
     * приём в аналитике, чтобы не терять просмотры неавторизованных гостей).
     */
    private function resolveSessionId(Request $request): string
    {
        if ($request->hasSession()) {
            $id = $request->session()->getId();

            if ($id !== '') {
                return $id;
            }
        }

        $fingerprint = (string) $request->ip() . '|' . (string) $request->userAgent();

        return hash('sha256', $fingerprint);
    }
}
