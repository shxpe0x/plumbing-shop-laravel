<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Http\Requests\ConfirmPasswordResetRequest;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Requests\PasswordResetRequest;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Models\AuthToken;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\LoginThrottler;
use App\Modules\Cart\Services\CartService;
use App\Modules\Notification\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth as AuthFacade;
use Illuminate\View\View;

/**
 * AuthController — формы и обработчики регистрации/входа/сброса пароля
 * (Req 7.1–7.10, 18.6, 20.6, 20.9).
 *
 * Сообщения и UX:
 *  - Единое сообщение «Неверный email или пароль» при неудачном входе (7.7).
 *  - Per-field валидация в FormRequest, ранее введённые значения сохраняются
 *    через `withInput()->withErrors()` (7.3).
 *  - Подтверждение email и сброс пароля — одноразовые токены с TTL 24ч/60м (7.5, 7.8).
 *  - Троттлинг входа (7.10, 20.9) через {@see LoginThrottler}.
 */
final class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly LoginThrottler $throttler,
        private readonly CartService $cart,
        private readonly NotificationDispatcher $notifier,
    ) {
    }

    // ---- Register --------------------------------------------------------

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        // Стандартное успешное сообщение, которое показываем независимо от того,
        // создан ли новый пользователь, чтобы атакующий не отличал «email занят»
        // от «всё ок» (no-enumeration, см. Req 7.4 + best practice).
        $standardMessage = 'Если адрес ещё не зарегистрирован, мы отправили на него ссылку для подтверждения email.';

        // Если пользователь с таким email уже существует — тихо завершаем
        // обработку. Никакой записи и никакого нового письма.
        $existing = User::query()->where('email', $request->validated('email'))->first();
        if ($existing !== null) {
            return redirect('/login')->with('status', $standardMessage);
        }

        try {
            $user = $this->auth->register($request->validated());
        } catch (\Illuminate\Database\QueryException $e) {
            // Race condition: между select-ом выше и insert-ом успели создать
            // запись. Поведение должно быть таким же, как при дубликате.
            return redirect('/login')->with('status', $standardMessage);
        }

        // Отправляем письмо с подтверждением (Req 7.5).
        $token = $user->authTokens()
            ->where('kind', AuthToken::KIND_EMAIL_VERIFY)
            ->orderByDesc('id')
            ->first();
        if ($token !== null) {
            $verifyUrl = url('/email/verify?token='.urlencode($token->token));
            $this->notifier->email(
                $user->email,
                'email_verification',
                ['url' => $verifyUrl, 'name' => $user->full_name],
                target: 'user',
                targetId: $user->id,
            );
        }

        return redirect('/login')->with('status', $standardMessage);
    }

    public function verifyEmail(Request $request): RedirectResponse
    {
        $token = (string) $request->query('token', '');

        if ($token === '' || ! $this->auth->confirmEmail($token)) {
            return redirect('/login')->with('error',
                'Ссылка подтверждения недействительна или истекла. Запросите новую.');
        }

        return redirect('/login')->with('status',
            'Email подтверждён. Можете войти в личный кабинет.');
    }

    // ---- Login -----------------------------------------------------------

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $email = (string) $request->input('email');
        $password = (string) $request->input('password');
        $ip = (string) $request->ip();

        if ($this->throttler->tooManyAttempts($ip, $email)) {
            $seconds = $this->throttler->secondsUntilUnblock($ip, $email);
            return back()
                ->withInput($request->except('password'))
                ->withErrors([
                    'email' => "Слишком много попыток входа. Попробуйте через {$seconds} сек.",
                ]);
        }

        $user = $this->auth->login($email, $password, $ip);
        $this->throttler->recordAttempt($ip, $email, success: $user !== false);

        if ($user === false) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['email' => 'Неверный email или пароль.']);
        }

        $this->throttler->reset($ip, $email);

        // Запоминаем последний вход (Блок 4 — для админ-журнала).
        $user->update(['last_login_at' => now()]);

        // Слияние гостевой корзины при логине (one-shot).
        $sid = $request->cookie(CartService::GUEST_COOKIE);
        if (is_string($sid) && $sid !== '') {
            $this->cart->mergeGuestCart($sid, $user->id);
        }

        $request->session()->regenerate();

        return redirect()->intended('/account');
    }

    public function logout(Request $request): RedirectResponse
    {
        AuthFacade::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    // ---- Password reset --------------------------------------------------

    public function showPasswordResetRequest(): View
    {
        return view('auth.password-request');
    }

    public function requestPasswordReset(PasswordResetRequest $request): RedirectResponse
    {
        $email = (string) $request->input('email');
        $this->auth->requestPasswordReset($email);

        $user = User::query()->where('email', $email)->first();
        if ($user !== null) {
            $token = $user->authTokens()
                ->where('kind', AuthToken::KIND_PASSWORD_RESET)
                ->orderByDesc('id')
                ->first();
            if ($token !== null) {
                $resetUrl = url('/password/reset?token='.urlencode($token->token));
                $this->notifier->email(
                    $email,
                    'password_reset',
                    ['url' => $resetUrl, 'name' => $user->full_name],
                    target: 'user',
                    targetId: $user->id,
                );
            }
        }

        return redirect('/login')->with('status',
            'Если учётная запись с таким email существует, мы отправили на неё ссылку для сброса пароля.');
    }

    public function showPasswordResetForm(Request $request): View
    {
        return view('auth.password-reset', [
            'token' => (string) $request->query('token', ''),
        ]);
    }

    public function confirmPasswordReset(ConfirmPasswordResetRequest $request): RedirectResponse
    {
        $ok = $this->auth->resetPassword(
            (string) $request->input('token'),
            (string) $request->input('password')
        );

        if (! $ok) {
            return back()->withErrors([
                'token' => 'Ссылка сброса пароля недействительна или истекла.',
            ]);
        }

        return redirect('/login')->with('status',
            'Пароль обновлён. Войдите с новым паролем.');
    }
}
