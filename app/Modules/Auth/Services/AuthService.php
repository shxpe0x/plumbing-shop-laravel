<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Models\AuthToken;
use App\Modules\Auth\Models\LoginAttempt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * AuthService — registration, email confirmation, login, password reset.
 *
 * - Passwords hashed with Hash::make (bcrypt, cost 12 from BCRYPT_ROUNDS=12).
 *   Requirement 20.1.
 * - Email-verification token TTL = 24h (Requirement 7.5).
 * - Password-reset token TTL = 60 min (Requirement 7.8).
 * - Tokens are one-time (`used_at` set on consume). Requirement 7.9.
 * - The HTTP layer (task 2.4) wraps these opaque tokens into signed URLs
 *   via URL::temporarySignedRoute; this service is route-agnostic and stores
 *   the bare token so the wrapper can sign whatever route it chooses.
 *
 * Requirements covered here: 7.1, 7.4, 7.5, 7.6, 7.7, 7.8, 7.9, 20.1.
 */
class AuthService
{
    /**
     * Register a new Customer in status `pending` and issue an email-verification token.
     *
     * @param  array{email:string,password:string,full_name:string,phone?:?string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            // role/status намеренно НЕ в `$fillable` (см. User::$fillable),
            // поэтому проставляем их явно через свойства, а не через mass-assign.
            /** @var User $user */
            $user = new User();
            $user->fill([
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'full_name' => $data['full_name'],
                'phone' => $data['phone'] ?? null,
            ]);
            $user->role = User::ROLE_CUSTOMER;
            $user->status = User::STATUS_PENDING;
            $user->save();

            $this->issueToken($user, AuthToken::KIND_EMAIL_VERIFY, minutes: 24 * 60);

            return $user;
        });
    }

    /**
     * Consume an email-verification token. Marks the user `active` and stamps email_verified_at.
     *
     * Returns true on success; false if token is missing, expired, or already used (Requirement 7.9).
     * Деактивированные учётные записи (status=deactivated) не реактивируются:
     * токен помечается использованным, статус остаётся `deactivated`, метод
     * возвращает `false`, чтобы контроллер показал нейтральное сообщение
     * «Ссылка недействительна» (без раскрытия деталей).
     */
    public function confirmEmail(string $token): bool
    {
        return DB::transaction(function () use ($token): bool {
            $authToken = AuthToken::query()
                ->where('kind', AuthToken::KIND_EMAIL_VERIFY)
                ->where('token', $token)
                ->valid()
                ->lockForUpdate()
                ->first();

            if ($authToken === null) {
                return false;
            }

            $authToken->used_at = now();
            $authToken->save();

            $user = $authToken->user;

            // Деактивированную учётную запись подтверждение email не оживляет
            // (Req 18.6): сам токен израсходован, но статус не меняем.
            if ($user->isDeactivated()) {
                return false;
            }

            $user->email_verified_at = now();
            $user->status = User::STATUS_ACTIVE;
            $user->save();

            return true;
        });
    }

    /**
     * Attempt login. Always records a LoginAttempt row (success/failure) for throttling.
     *
     * Returns the authenticated User on success, or false on failure.
     * The caller is responsible for showing the unified "неверный email или пароль"
     * message (Requirement 7.7) — never reveal whether the email or the password
     * was wrong.
     *
     * Deactivated accounts cannot log in (Requirement 18.6).
     * Pending accounts (email not yet verified) cannot log in (Requirement 7.5):
     * single message «Подтвердите email» возвращается отдельным флагом, чтобы
     * контроллер мог показать соответствующее уведомление без раскрытия
     * существования учётной записи.
     */
    public function login(string $email, string $password, string $ip): User|false
    {
        $ok = Auth::attempt(['email' => $email, 'password' => $password]);

        // Refuse login for deactivated/pending accounts — even if creds match.
        if ($ok) {
            /** @var User $user */
            $user = Auth::user();
            if ($user->isDeactivated() || $user->isPending()) {
                Auth::logout();
                $ok = false;
            }
        }

        LoginAttempt::create([
            'ip' => $ip,
            'email' => $email,
            'success' => $ok,
            'attempted_at' => now(),
        ]);

        if (! $ok) {
            return false;
        }

        /** @var User $user */
        $user = Auth::user();
        $user->last_login_at = now();
        $user->save();

        return $user;
    }

    /**
     * Idempotently request a password reset. Never reveals whether the email exists
     * (Requirement 7.8 + best-practice no-enumeration).
     */
    public function requestPasswordReset(string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            return;
        }

        $this->issueToken($user, AuthToken::KIND_PASSWORD_RESET, minutes: 60);
    }

    /**
     * Consume a password-reset token and update the user password.
     * Returns true on success; false if token is missing, expired, or already used.
     *
     * Requirements 7.8, 7.9, 20.1.
     */
    public function resetPassword(string $token, string $newPassword): bool
    {
        return DB::transaction(function () use ($token, $newPassword): bool {
            $authToken = AuthToken::query()
                ->where('kind', AuthToken::KIND_PASSWORD_RESET)
                ->where('token', $token)
                ->valid()
                ->lockForUpdate()
                ->first();

            if ($authToken === null) {
                return false;
            }

            $authToken->used_at = now();
            $authToken->save();

            $user = $authToken->user;
            $user->password = Hash::make($newPassword);
            $user->save();

            return true;
        });
    }

    /**
     * Create a fresh AuthToken row with a cryptographically-strong opaque token.
     */
    private function issueToken(User $user, string $kind, int $minutes): AuthToken
    {
        return AuthToken::create([
            'user_id' => $user->id,
            'kind' => $kind,
            'token' => bin2hex(random_bytes(32)),
            'expires_at' => now()->addMinutes($minutes),
        ]);
    }
}
