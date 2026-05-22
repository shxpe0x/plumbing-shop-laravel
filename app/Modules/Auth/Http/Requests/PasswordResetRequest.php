<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PasswordResetRequest — валидация формы восстановления пароля (Req 7.8).
 *
 * Шаг 1: запрос на сброс — только email.
 * Шаг 2: новый пароль (см. ConfirmPasswordResetRequest).
 */
final class PasswordResetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:254'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Укажите email.',
            'email.email'    => 'Введите корректный email.',
        ];
    }
}
