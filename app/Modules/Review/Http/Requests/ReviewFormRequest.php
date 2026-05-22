<?php

declare(strict_types=1);

namespace App\Modules\Review\Http\Requests;

use App\Modules\Review\Models\Review;
use Illuminate\Foundation\Http\FormRequest;

/**
 * ReviewFormRequest — валидация формы отправки отзыва.
 *
 * Покрытие требований:
 *  - 12.2 — форма доступна только Registered_User; гость должен видеть
 *           сообщение и редиректиться на страницу входа за ≤2 сек.
 *           Авторизация ниже отказывает гостю; логика редиректа реализуется
 *           контроллером (см. задачу 12.1, привязка к UI — позднее).
 *  - 12.3 — обязательные поля: оценка (целое 1..5) и текст отзыва (10..2000
 *           символов). Дополнительно валидируем `kind` как
 *           `product|shop` и привязку к существующему товару при
 *           kind=product.
 *  - 12.4 — при невалидных данных Laravel автоматически возвращает 422 с
 *           per-field ошибками; сообщения переопределены на русский язык
 *           в {@see self::messages()}, чтобы соответствовать UX-требованию
 *           «отказ + per-field сообщение за ≤2 сек».
 */
class ReviewFormRequest extends FormRequest
{
    /**
     * Только Registered_User может отправлять отзывы (Requirement 12.2).
     * Гостю запрос отклоняется на уровне авторизации FormRequest, а
     * контроллер при необходимости делает редирект на страницу входа.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $kinds = sprintf('%s,%s', Review::KIND_PRODUCT, Review::KIND_SHOP);

        return [
            'rating'     => ['required', 'integer', 'min:1', 'max:5'],
            'text'       => ['required', 'string', 'min:10', 'max:2000'],
            'kind'       => ['required', 'string', 'in:'.$kinds],
            'product_id' => [
                'required_if:kind,'.Review::KIND_PRODUCT,
                'integer',
                'exists:products,id',
            ],
        ];
    }

    /**
     * Русскоязычные per-field сообщения (Requirement 12.4).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Укажите оценку.',
            'rating.integer'  => 'Оценка должна быть целым числом.',
            'rating.min'      => 'Оценка должна быть не меньше :min.',
            'rating.max'      => 'Оценка должна быть не больше :max.',

            'text.required' => 'Введите текст отзыва.',
            'text.string'   => 'Текст отзыва должен быть строкой.',
            'text.min'      => 'Текст отзыва должен содержать не менее :min символов.',
            'text.max'      => 'Текст отзыва должен содержать не более :max символов.',

            'kind.required' => 'Укажите тип отзыва.',
            'kind.string'   => 'Тип отзыва должен быть строкой.',
            'kind.in'       => 'Тип отзыва должен быть «product» или «shop».',

            'product_id.required_if' => 'Укажите товар, к которому относится отзыв.',
            'product_id.integer'     => 'Идентификатор товара должен быть целым числом.',
            'product_id.exists'      => 'Указанный товар не найден.',
        ];
    }

    /**
     * Атрибуты для подстановки в стандартные сообщения, если они вдруг
     * будут использованы вместо явных {@see self::messages()}.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'rating'     => 'оценка',
            'text'       => 'текст отзыва',
            'kind'       => 'тип отзыва',
            'product_id' => 'товар',
        ];
    }
}
