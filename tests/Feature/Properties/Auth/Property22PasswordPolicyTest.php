<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 22: Регистрация — политика паролей
// Validates: Requirements 7.2

namespace Tests\Feature\Properties\Auth;

use App\Modules\Auth\Http\Requests\RegisterRequest;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class Property22PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_passwords_outside_policy_are_rejected_and_compliant_passwords_pass(): void
    {
        $rules = (new RegisterRequest())->rules();

        $this
            ->forAll(Generator\choose(1, 200))
            ->then(function (int $len): void {
                // Сгенерируем три варианта пароля длины $len:
                //  1) только буквы (нарушает «≥1 цифра»);
                //  2) только цифры (нарушает «≥1 буква»);
                //  3) буквы+цифры (валидный, если 8 ≤ len ≤ 128).
                $lettersOnly = str_repeat('a', max(1, $len));
                $digitsOnly  = str_repeat('1', max(1, $len));

                if ($len >= 2) {
                    $mixed = str_repeat('a', $len - 1).'1';
                } else {
                    $mixed = 'a';
                }

                $this->assertPolicy($lettersOnly, expectedValid: false, reason: 'буквы без цифр');
                $this->assertPolicy($digitsOnly, expectedValid: false, reason: 'цифры без букв');

                $shouldPass = $len >= 8 && $len <= 128;
                $this->assertPolicy($mixed, expectedValid: $shouldPass, reason: "длина $len");
            });
    }

    private function assertPolicy(string $password, bool $expectedValid, string $reason): void
    {
        $rules = (new RegisterRequest())->rules();
        // Изолируем правило только пароля — нас интересует именно policy.
        $passwordRules = $rules['password'];

        $v = Validator::make([
            'password' => $password,
            'password_confirmation' => $password,
        ], ['password' => $passwordRules]);

        $isValid = ! $v->fails();
        $this->assertSame($expectedValid, $isValid,
            "Pwd policy mismatch ({$reason}): пароль ".strlen($password)." chars");
    }
}
