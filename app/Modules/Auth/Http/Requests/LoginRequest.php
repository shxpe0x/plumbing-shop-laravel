<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * LoginRequest — валидация формы входа (Req 7.6, 7.7).
 *
 * Сообщения об ошибках валидации не раскрывают, какая часть данных некорректна
 * (Req 7.7). Единое сообщение «Неверный email или пароль» формирует контроллер
 * на этапе attempt, а здесь проверяется только наличие и базовая структура.
 */
final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email'    => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required'    => 'Укажите email.',
            'email.email'       => 'Введите корректный email.',
            'password.required' => 'Укажите пароль.',
        ];
    }
}
