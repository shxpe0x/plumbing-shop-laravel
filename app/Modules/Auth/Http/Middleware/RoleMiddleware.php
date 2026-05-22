<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware ограничения доступа по ролям (Req 18.5, 18.6, 20.6).
 *
 * Использование в routes/web.php:
 *  - Route::middleware('role:administrator')->group(...)
 *  - Route::middleware('role:administrator,content_manager')->group(...)
 *
 * Поведение:
 *  - Если пользователь не аутентифицирован → редирект на /login с сохранением
 *    исходного URL (intended), чтобы вернуть пользователя сюда после входа
 *    (Req 20.6).
 *  - Если у учётной записи статус `deactivated` → выход из текущей сессии и
 *    редирект на /login с flash-сообщением «Учётная запись отключена»
 *    (Req 18.6).
 *  - Если роль пользователя не входит в допустимый список → abort(403).
 *    Шаблон resources/views/errors/403.blade.php рендерит общую страницу
 *    «Доступ запрещён», не раскрывая структуру Admin_Panel (Req 18.5).
 */
final class RoleMiddleware
{
    /** Сообщение, которое показывается на странице входа после блокировки. */
    public const MESSAGE_DEACTIVATED = 'Учётная запись отключена';

    /**
     * @param  string  ...$roles  Допустимые роли. Принимаются в любом регистре,
     *                            чтобы согласовать spec-имена (Administrator,
     *                            Content_Manager) и нижний регистр в БД.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = array_map(static fn (string $r): string => strtolower($r), $roles);

        $user = Auth::user();

        if ($user === null) {
            return $this->redirectGuestToLogin($request);
        }

        /** @var User $user */
        if ($user->isDeactivated()) {
            // Сессия осталась активной с момента, когда запись была активна,
            // либо администратор только что выполнил деактивацию (Req 18.6).
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect($this->loginUrl())
                ->with('status', self::MESSAGE_DEACTIVATED);
        }

        if (! in_array($user->role, $allowed, true)) {
            // Доступ запрещён без раскрытия содержимого Admin_Panel (Req 18.5).
            abort(403);
        }

        return $next($request);
    }

    /**
     * Гость — сохраняем intended URL и редиректим на форму входа (Req 20.6).
     */
    private function redirectGuestToLogin(Request $request): Response
    {
        if ($request->expectsJson()) {
            abort(401);
        }

        return redirect()->guest($this->loginUrl());
    }

    /**
     * Безопасный резолвер пути формы входа: используем именованный маршрут
     * `login`, если он зарегистрирован; иначе — стандартный фолбек /login.
     * Это снимает зависимость middleware от порядка загрузки routes.
     */
    private function loginUrl(): string
    {
        if (Route::has('login')) {
            return route('login');
        }

        return '/login';
    }
}
