<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Requests;

use App\Modules\Order\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

/**
 * CheckoutFormRequest — валидация формы оформления заказа.
 *
 * Покрытие требований 6.1, 6.2, 6.4:
 *  - ФИО:           обязательное, 2..150 символов;
 *  - телефон:       обязательное, в международном формате, 10..15 цифр
 *                   (опциональный «+» перед цифрами);
 *  - email:         обязательное, валидный формат, ≤254 символов;
 *  - адрес:         обязательное, 5..500 символов;
 *  - способ оплаты: обязательное, ровно одно значение из набора
 *                   {online, on_delivery} (Requirement 6.2);
 *  - комментарий:   необязательное, 0..1000 символов.
 *
 * Поведение при невалидной форме (Requirement 6.4):
 *  - Laravel автоматически возвращает 422 c per-field ошибками, а Blade-форма
 *    благодаря `old('field')` восстанавливает ранее введённые Customer значения.
 *  - Сообщения переопределены на русский язык в {@see self::messages()}.
 *
 * Сценарий «корзина пуста» (Requirement 6.3) обрабатывается на уровне
 * сервисного слоя: {@see \App\Modules\Order\Services\OrderService::place()}
 * бросает DomainException, если корзина не содержит ни одной позиции.
 * Это сделано умышленно — состояние корзины не относится к структуре формы
 * и не должно проверяться валидатором HTTP-запроса.
 */
class CheckoutFormRequest extends FormRequest
{
    /**
     * Авторизация запроса. Оформление заказа допускается и для гостя
     * (Requirement 6.1 — учётная запись не обязательна).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Правила валидации (Requirements 6.1, 6.2).
     *
     * Регулярное выражение телефона `^\+?\d{10,15}$` соответствует
     * международному формату E.164: 10..15 цифр с опциональным «+» в начале.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $paymentMethods = sprintf(
            'in:%s,%s',
            Order::PAYMENT_ONLINE,
            Order::PAYMENT_ON_DELIVERY,
        );

        return [
            'full_name'      => ['required', 'string', 'min:2', 'max:150'],
            'phone'          => ['required', 'string', 'regex:/^\+?\d{10,15}$/'],
            'email'          => ['required', 'email', 'max:254'],
            'address'        => ['required', 'string', 'min:5', 'max:500'],
            'payment_method' => ['required', 'string', $paymentMethods],
            'comment'        => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Русскоязычные сообщения об ошибках для пер-полевого вывода
     * (Requirement 6.4 — рядом с каждым некорректным полем с указанием
     * причины ошибки).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Укажите ФИО.',
            'full_name.string'   => 'ФИО должно быть строкой.',
            'full_name.min'      => 'ФИО должно содержать не менее :min символов.',
            'full_name.max'      => 'ФИО должно содержать не более :max символов.',

            'phone.required' => 'Укажите номер телефона.',
            'phone.string'   => 'Номер телефона должен быть строкой.',
            'phone.regex'    => 'Укажите телефон в международном формате: 10–15 цифр, опционально с «+».',

            'email.required' => 'Укажите адрес электронной почты.',
            'email.email'    => 'Введите корректный адрес электронной почты.',
            'email.max'      => 'Адрес электронной почты не должен превышать :max символов.',

            'address.required' => 'Укажите адрес доставки.',
            'address.string'   => 'Адрес доставки должен быть строкой.',
            'address.min'      => 'Адрес доставки должен содержать не менее :min символов.',
            'address.max'      => 'Адрес доставки должен содержать не более :max символов.',

            'payment_method.required' => 'Выберите способ оплаты.',
            'payment_method.string'   => 'Способ оплаты должен быть строкой.',
            'payment_method.in'       => 'Способ оплаты должен быть одним из: онлайн-оплата, оплата при получении.',

            'comment.string' => 'Комментарий должен быть строкой.',
            'comment.max'    => 'Комментарий не должен превышать :max символов.',
        ];
    }

    /**
     * Атрибуты для подстановки в стандартные сообщения (если они вдруг будут
     * использованы вместо явных {@see self::messages()}). Дополняет UX —
     * например, при автоматических сообщениях типа `:attribute is required`.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'full_name'      => 'ФИО',
            'phone'          => 'телефон',
            'email'          => 'электронная почта',
            'address'        => 'адрес доставки',
            'payment_method' => 'способ оплаты',
            'comment'        => 'комментарий',
        ];
    }
}
