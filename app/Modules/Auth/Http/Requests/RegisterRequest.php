<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * RegisterRequest — валидация формы регистрации (Req 7.1, 7.2, 7.3, 7.4).
 *
 *  - email   (RFC 5322, 5..254);
 *  - пароль  (8..128, ≥1 буква + ≥1 цифра);
 *  - confirm пароля;
 *  - ФИО     (2..150);
 *  - телефон (10..15 цифр, опц. «+»).
 *
 * Уникальность email НЕ проверяется на уровне FormRequest, чтобы не
 * раскрывать факт существования аккаунта (account-enumeration). Дубликат
 * ловится контроллером и возвращает тот же UX, что и успешная регистрация.
 */
final class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Нормализация телефона перед валидацией: маска вида «+7 (905) 123-45-67»
     * приходит с разделителями, серверу нужны только цифры. Также исправляем
     * ведущую 8 на 7 для российских номеров.
     */
    protected function prepareForValidation(): void
    {
        $phone = (string) $this->input('phone', '');
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        if ($digits !== '' && str_starts_with($digits, '8')) {
            $digits = '7' . substr($digits, 1);
        }
        $this->merge(['phone' => $digits !== '' ? '+' . $digits : '']);
    }

    /**
     * @return array<string, list<string|object>>
     */
    public function rules(): array
    {
        // ВАЖНО: правило `unique` намеренно НЕ применяем здесь, чтобы
        // не раскрывать существование email-а атакующему (no-enumeration,
        // см. Req 7.4 + best-practice). Дубликат обрабатывается в контроллере:
        // ответ тот же, что при успехе, но новый пользователь не создаётся
        // (фактическая дедупликация — на UNIQUE-индексе таблицы users.email).
        return [
            'email'                 => ['required', 'email:rfc', 'min:5', 'max:254'],
            'password'              => [
                'required',
                'string',
                'min:8',
                'max:128',
                'confirmed',
                'regex:/[A-Za-zА-Яа-я]/u',
                'regex:/\d/',
            ],
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone'     => ['required', 'string', 'regex:/^\+?\d{10,15}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required' => 'Укажите email.',
            'email.email'    => 'Введите корректный email.',
            'email.min'      => 'Email должен содержать не менее :min символов.',
            'email.max'      => 'Email должен содержать не более :max символов.',

            'password.required'  => 'Укажите пароль.',
            'password.min'       => 'Пароль должен содержать не менее :min символов.',
            'password.max'       => 'Пароль должен содержать не более :max символов.',
            'password.confirmed' => 'Подтверждение пароля не совпадает с паролем.',
            'password.regex'     => 'Пароль должен содержать хотя бы одну букву и одну цифру.',

            'full_name.required' => 'Укажите ФИО.',
            'full_name.min'      => 'ФИО должно содержать не менее :min символов.',
            'full_name.max'      => 'ФИО должно содержать не более :max символов.',

            'phone.required' => 'Укажите телефон.',
            'phone.regex'    => 'Телефон должен содержать 10–15 цифр с опциональным «+».',
        ];
    }
}
