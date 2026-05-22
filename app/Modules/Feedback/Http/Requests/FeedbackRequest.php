<?php

declare(strict_types=1);

namespace App\Modules\Feedback\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FeedbackRequest — валидация форм обратной связи (Req 10.2, 10.5–10.7, 11.4).
 *
 * Поддерживает три kind:
 *  - callback         (имя 2..100, телефон, удобное время)
 *  - contact_main     (имя 2..100, email, тема 3..200, сообщение 10..2000)
 *  - contact_compact  (имя 2..50, email, сообщение 10..1000)
 */
final class FeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $kind = (string) $this->input('kind', 'contact_compact');

        return match ($kind) {
            'callback' => [
                'kind'           => ['required', 'in:callback'],
                'name'           => ['required', 'string', 'min:2', 'max:100'],
                'phone'          => ['required', 'string', 'regex:/^(\+7\d{10}|8\d{10})$/'],
                'preferred_time' => ['required', 'string', 'max:50'],
            ],
            'contact_main' => [
                'kind'    => ['required', 'in:contact_main'],
                'name'    => ['required', 'string', 'min:2', 'max:100'],
                'email'   => ['required', 'email:rfc', 'max:254'],
                'subject' => ['required', 'string', 'min:3', 'max:200'],
                'message' => ['required', 'string', 'min:10', 'max:2000'],
            ],
            default => [
                'kind'    => ['required', 'in:contact_compact'],
                'name'    => ['required', 'string', 'min:2', 'max:50'],
                'email'   => ['required', 'email:rfc', 'max:254'],
                'message' => ['required', 'string', 'min:10', 'max:1000'],
            ],
        };
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required'   => 'Укажите имя.',
            'name.min'        => 'Имя должно содержать не менее :min символов.',
            'name.max'        => 'Имя должно содержать не более :max символов.',
            'phone.required'  => 'Укажите телефон.',
            'phone.regex'     => 'Телефон в формате +7XXXXXXXXXX или 8XXXXXXXXXX.',
            'preferred_time.required' => 'Выберите удобное время.',
            'email.required'  => 'Укажите email.',
            'email.email'     => 'Введите корректный email.',
            'subject.required' => 'Укажите тему.',
            'subject.min'      => 'Тема должна содержать не менее :min символов.',
            'message.required' => 'Введите сообщение.',
            'message.min'      => 'Сообщение должно содержать не менее :min символов.',
            'message.max'      => 'Сообщение должно содержать не более :max символов.',
        ];
    }
}
