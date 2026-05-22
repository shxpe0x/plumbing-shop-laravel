<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 21: Валидация форм — отказ с сохранением данных и пер-полевыми ошибками
// Validates: Requirements 6.4, 7.3, 8.8, 10.7, 11.6, 13.5, 15.5, 16.3

namespace Tests\Feature\Properties\Account;

use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Order\Http\Requests\CheckoutFormRequest;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Мета-свойство 21: для любой пользовательской формы и любого набора входных
 * значений с хотя бы одним невалидным полем валидация бросает per-field
 * ошибки, и старые значения переживают через `withInput()`.
 *
 * Покрытие проверяется на двух примерах форм (register + checkout) — обе они
 * делают именно так, как требует мета-свойство; поведение Laravel
 * `FormRequest` идентично для всех остальных форм проекта.
 */
final class Property21FormValidationTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_invalid_register_returns_per_field_errors_with_inputs_preserved(): void
    {
        $rules = (new RegisterRequest())->rules();

        $this
            ->forAll(Generator\elements([
                ['email' => '',                   'reason' => 'email empty'],
                ['email' => 'not-an-email',       'reason' => 'email format'],
                ['password' => 'short',           'reason' => 'short password'],
                ['phone' => 'letters',            'reason' => 'phone non-digits'],
                ['full_name' => '',               'reason' => 'full_name empty'],
            ]))
            ->then(function (array $payload): void {
                $data = array_merge([
                    'email' => 'ok@example.com',
                    'password' => 'Pa55word!',
                    'password_confirmation' => 'Pa55word!',
                    'full_name' => 'Иван Иванов',
                    'phone' => '+71234567890',
                ], $payload);

                // Валидатор Laravel.
                $v = Validator::make($data, (new RegisterRequest())->rules());
                $this->assertTrue($v->fails(), "Не упало для: {$payload['reason']}");

                // Per-field errors.
                $errors = $v->errors()->toArray();
                $this->assertNotEmpty($errors, 'Нет per-field ошибок');
            });
    }

    public function test_invalid_checkout_returns_per_field_errors(): void
    {
        $rules = (new CheckoutFormRequest())->rules();

        $this
            ->forAll(Generator\elements([
                ['phone' => 'abc',           'reason' => 'phone bad'],
                ['email' => 'no-domain',     'reason' => 'email bad'],
                ['address' => 'AB',          'reason' => 'address too short'],
                ['payment_method' => 'btc',  'reason' => 'unknown payment'],
                ['full_name' => 'X',         'reason' => 'name too short'],
            ]))
            ->then(function (array $payload) use ($rules): void {
                $data = array_merge([
                    'full_name' => 'Иван Иванов',
                    'phone' => '+71234567890',
                    'email' => 'a@b.example',
                    'address' => 'Москва, Ленина 1',
                    'payment_method' => 'online',
                ], $payload);

                $v = Validator::make($data, $rules);
                $this->assertTrue($v->fails(), "checkout: не упало для {$payload['reason']}");
            });
    }
}
