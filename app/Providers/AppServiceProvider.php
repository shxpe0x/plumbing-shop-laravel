<?php

namespace App\Providers;

use App\Modules\AdminPanel\Models\Setting;
use App\Modules\Cart\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // CartService держит ссылку на текущий Request и Auth-фабрику. Singleton
        // здесь безопасен, потому что Laravel создаёт новый контейнер на каждый
        // запрос (testing-сценарии тоже refreshContainer()).
        $this->app->singleton(CartService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Виджет онлайн-чата управляется флагом `settings.chat_enabled`
        // (Req 10.9). Composer подмешивает актуальное значение настройки
        // в каждое включение партиала чата.
        View::composer('partials.chat-widget', function ($view) {
            $view->with('chatEnabled', \App\Modules\AdminPanel\Models\Setting::current()->chat_enabled);
        });

        // Именованные RateLimiters. В тестовом окружении все лимиты сняты,
        // чтобы property-based тесты могли свободно отправлять сотни запросов
        // в одну минуту. На проде каждый лимит ограничивает абуз отдельной
        // ручки (см. routes/web.php → middleware('throttle:NAME')).
        $isTesting = $this->app->environment('testing');

        \Illuminate\Support\Facades\RateLimiter::for('public-search', function (Request $request) use ($isTesting) {
            if ($isTesting) {
                return \Illuminate\Cache\RateLimiting\Limit::none();
            }
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(60)->by($request->ip());
        });

        \Illuminate\Support\Facades\RateLimiter::for('register', function (Request $request) use ($isTesting) {
            if ($isTesting) {
                return \Illuminate\Cache\RateLimiting\Limit::none();
            }
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by($request->ip());
        });

        \Illuminate\Support\Facades\RateLimiter::for('password-reset-request', function (Request $request) use ($isTesting) {
            if ($isTesting) {
                return \Illuminate\Cache\RateLimiting\Limit::none();
            }
            // 5 запросов / 10 минут — достаточно для пользователя, но обрезает abuse.
            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinutes(10, 5)->by($request->ip()),
            ];
        });

        \Illuminate\Support\Facades\RateLimiter::for('password-reset-confirm', function (Request $request) use ($isTesting) {
            if ($isTesting) {
                return \Illuminate\Cache\RateLimiting\Limit::none();
            }
            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinutes(10, 10)->by($request->ip()),
            ];
        });

        \Illuminate\Support\Facades\RateLimiter::for('feedback', function (Request $request) use ($isTesting) {
            if ($isTesting) {
                return \Illuminate\Cache\RateLimiting\Limit::none();
            }
            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinutes(10, 5)->by($request->ip()),
            ];
        });

        \Illuminate\Support\Facades\RateLimiter::for('login-form', function (Request $request) use ($isTesting) {
            if ($isTesting) {
                return \Illuminate\Cache\RateLimiting\Limit::none();
            }
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by($request->ip());
        });
    }
}
