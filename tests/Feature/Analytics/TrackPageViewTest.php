<?php

declare(strict_types=1);

namespace Tests\Feature\Analytics;

use App\Modules\Analytics\Http\Middleware\TrackPageView;
use App\Modules\Analytics\Jobs\RecordPageView;
use App\Modules\Analytics\Models\PageView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Покрывает middleware TrackPageView (задача 17.1, Requirement 17.2).
 *
 * Acceptance criteria выводимые из дизайна:
 *  - GET к публичной странице → запись в page_views с (path, user_id, ip_hash,
 *    viewed_at, session_id), асинхронно (через dispatchAfterResponse).
 *  - не-GET и служебные маршруты (admin, api, up, ...) НЕ создают записи.
 *  - сырой IP не сохраняется — только sha256.
 */
final class TrackPageViewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Регистрируем тестовые маршруты в web-группе, чтобы middleware
        // TrackPageView (зарегистрированный в bootstrap/app.php) применился.
        Route::middleware('web')->group(function (): void {
            Route::get('/_test/public', static fn () => 'ok')->name('test.public');
            Route::post('/_test/public', static fn () => 'ok')->name('test.public.post');
            Route::get('/admin/_test', static fn () => 'admin-ok')->name('test.admin');
            Route::get('/api/_test', static fn () => 'api-ok')->name('test.api');
        });
    }

    public function test_get_to_public_route_records_page_view_after_response(): void
    {
        Bus::fake([RecordPageView::class]);

        $this->get('/_test/public')->assertOk();

        // dispatchAfterResponse() — отдельная очередь «после ответа»,
        // которую Bus::fake перехватывает как dispatchedAfterResponse.
        Bus::assertDispatchedAfterResponse(
            RecordPageView::class,
            function (RecordPageView $job): bool {
                // Используем reflection, чтобы убедиться в snapshot-данных,
                // которые middleware зафиксировал до выполнения handler.
                $r = new \ReflectionObject($job);

                $path = $r->getProperty('path');
                $path->setAccessible(true);

                $sessionId = $r->getProperty('sessionId');
                $sessionId->setAccessible(true);

                $ipHash = $r->getProperty('ipHash');
                $ipHash->setAccessible(true);

                return $path->getValue($job) === '/_test/public'
                    // session_id всегда непустая строка, даже в SESSION_DRIVER=array
                    && $sessionId->getValue($job) !== ''
                    // ip_hash — sha256 → 64 hex символа, и не равен сырому IP
                    && preg_match('/^[a-f0-9]{64}$/', $ipHash->getValue($job)) === 1;
            }
        );
    }

    public function test_post_request_is_not_tracked(): void
    {
        Bus::fake([RecordPageView::class]);

        // CSRF выключен в `web` middleware группе тестов? Используем POST с CSRF-байпасом.
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class)
            ->post('/_test/public')
            ->assertOk();

        Bus::assertNotDispatchedAfterResponse(RecordPageView::class);
    }

    public function test_admin_routes_are_skipped(): void
    {
        Bus::fake([RecordPageView::class]);

        $this->get('/admin/_test')->assertOk();

        Bus::assertNotDispatchedAfterResponse(RecordPageView::class);
    }

    public function test_api_routes_are_skipped(): void
    {
        Bus::fake([RecordPageView::class]);

        $this->get('/api/_test')->assertOk();

        Bus::assertNotDispatchedAfterResponse(RecordPageView::class);
    }

    public function test_actual_record_is_persisted_when_job_executes(): void
    {
        // QUEUE_CONNECTION=sync + dispatchAfterResponse → job исполняется
        // в рамках terminate() цикла приложения, поэтому в БД должна быть запись.
        // Тестовый харнес Laravel сам вызывает terminate() после get(),
        // что синхронно прогоняет afterResponse-коллбеки.
        $this->get('/_test/public')->assertOk();

        $this->assertGreaterThanOrEqual(
            1,
            PageView::query()->count(),
            'TrackPageView должен записать просмотр в page_views.'
        );

        $row = PageView::query()->where('path', '/_test/public')->first();
        $this->assertNotNull($row, 'Ожидалась запись с path=/_test/public.');
        $this->assertNull($row->user_id);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $row->ip_hash);
        $this->assertNotEmpty($row->session_id);
        $this->assertNotNull($row->viewed_at);
    }

    public function test_middleware_is_registered_in_web_stack(): void
    {
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        $reflection = new \ReflectionObject($kernel);

        $router = $this->app->make(\Illuminate\Routing\Router::class);
        $groupMiddleware = $router->getMiddlewareGroups()['web'] ?? [];

        $this->assertContains(
            TrackPageView::class,
            $groupMiddleware,
            'TrackPageView должен быть зарегистрирован в группе web middleware.'
        );

        // Подавляем неиспользуемые переменные при отсутствии других проверок.
        unset($reflection);
    }
}
