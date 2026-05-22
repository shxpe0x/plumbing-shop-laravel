<?php

namespace App\Providers;

use App\Modules\AdminPanel\Models\Setting;
use App\Modules\Cart\Services\CartService;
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
            $view->with('chatEnabled', Setting::current()->chat_enabled);
        });
    }
}
