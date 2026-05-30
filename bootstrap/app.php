<?php

use App\Modules\Analytics\Http\Middleware\TrackPageView;
use App\Modules\Auth\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Доверие к прокси — нужно при работе через ngrok, чтобы Laravel
        // понимал, что внешний URL — HTTPS, и корректно генерировал ссылки
        // (route(), url(), редиректы) и cookie с флагом Secure.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_FORWARDED
            | Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_AWS_ELB);

        // Трекинг просмотров публичных страниц Storefront для Analytics_Module.
        // Дописывается в конец web-стека, чтобы попасть после StartSession
        // (нужен session id) и SubstituteBindings (полная маршрутизация).
        $middleware->web(append: [
            TrackPageView::class,
        ]);

        // Алиас `role:...` для маршрутов Admin_Panel (Req 18.5).
        // Применение: Route::middleware('role:administrator')->group(...)
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // Перенаправление гостя на форму входа с сохранением intended URL
        // (Req 20.6) — Authenticate middleware ищет именованный маршрут
        // login или принимает Closure-resolver.
        $middleware->redirectGuestsTo(fn () => route('auth.login.show'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
