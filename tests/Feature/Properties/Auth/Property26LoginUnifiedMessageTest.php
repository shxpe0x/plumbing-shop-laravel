<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 26: Вход — единое сообщение при неверных данных
// Validates: Requirements 7.7

namespace Tests\Feature\Properties\Auth;

use App\Models\User;
use App\Modules\Auth\Http\Controllers\AuthController;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\LoginThrottler;
use App\Modules\Cart\Services\CartService;
use App\Modules\Notification\Services\NotificationDispatcher;
use Eris\Attributes\ErisRepeat;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Property 26: для любых неверных учётных данных (неверный email,
 * неверный пароль, оба) сообщение всегда «Неверный email или пароль» и
 * не раскрывает, какая именно часть некорректна.
 *
 * Тестируем напрямую контроллер (без HTTP-стека), чтобы избежать
 * вмешательства middleware `throttle:10,1` на route /login.
 */
final class Property26LoginUnifiedMessageTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_unified_error_message_for_wrong_email_or_password(): void
    {
        User::factory()->create([
            'email'    => 'real@plumbing.test',
            'password' => Hash::make('Pa55word!'),
            'status'   => User::STATUS_ACTIVE,
        ]);

        $controller = new AuthController(
            $this->app->make(AuthService::class),
            $this->app->make(LoginThrottler::class),
            $this->app->make(CartService::class),
            $this->app->make(NotificationDispatcher::class),
        );

        $this
            ->forAll(Generator\elements([
                ['email' => 'real@plumbing.test', 'password' => 'wrong-password'],
                ['email' => 'unknown@plumbing.test', 'password' => 'Pa55word!'],
                ['email' => 'unknown@plumbing.test', 'password' => 'wrong'],
            ]))
            ->then(function (array $creds) use ($controller): void {
                // Каждая итерация — с уникальным IP, чтобы 15-мин окно
                // {@see LoginThrottler} не накапливало счётчики.
                $ip = '10.'.random_int(0, 255).'.'.random_int(0, 255).'.'.random_int(0, 255);

                $request = LoginRequest::create('/login', 'POST', $creds, [], [], [
                    'REMOTE_ADDR' => $ip,
                ]);
                $request->setLaravelSession($this->app->make('session.store'));
                $request->setContainer($this->app);
                $request->setRedirector($this->app->make('redirect'));

                $response = $controller->login($request);

                $this->assertSame(302, $response->getStatusCode());
                $errors = $request->session()->get('errors')->getBag('default')->toArray();

                $msg = (string) ($errors['email'][0] ?? '');
                $this->assertStringContainsString('Неверный email или пароль', $msg);
                $this->assertStringNotContainsString('пароль не', $msg);
                // Не должно раскрываться, что email не существует.
                $this->assertStringNotContainsString('такого email', $msg);
            });
    }
}
