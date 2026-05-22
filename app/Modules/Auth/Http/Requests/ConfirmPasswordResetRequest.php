<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ConfirmPasswordResetRequest — валидация формы установки нового пароля
 * (Req 7.2, 7.8). Применяется те же правила сложности пароля, что и при
 * регистрации.
 */
final class ConfirmPasswordResetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token'    => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'min:8',
                'max:128',
                'confirmed',
                'regex:/[A-Za-zА-Яа-я]/u',
                'regex:/\d/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required'  => 'Укажите новый пароль.',
            'password.min'       => 'Пароль должен содержать не менее :min символов.',
            'password.max'       => 'Пароль должен содержать не более :max символов.',
            'password.confirmed' => 'Подтверждение пароля не совпадает с паролем.',
            'password.regex'     => 'Пароль должен содержать хотя бы одну букву и одну цифру.',
            'token.required'     => 'Отсутствует токен сброса пароля.',
        ];
    }
}
