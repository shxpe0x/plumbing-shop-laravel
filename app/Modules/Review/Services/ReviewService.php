<?php

declare(strict_types=1);

namespace App\Modules\Review\Services;

use App\Models\User;
use App\Modules\Review\Models\Review;

/**
 * ReviewService — операции над отзывами (Review_Module).
 *
 * Этот сервис реализует часть задачи 12.1: создание нового отзыва
 * Registered_User в статусе «pending» (на модерации).
 *
 * Покрытие требований:
 *  - 12.3 — обязательные поля (rating 1..5 целое, text 10..2000 символов)
 *           уже провалидированы {@see \App\Modules\Review\Http\Requests\ReviewFormRequest};
 *           сервис лишь нормализует тип данных и сохраняет запись.
 *  - 12.5 — новый отзыв сохраняется со статусом
 *           {@see Review::STATUS_PENDING} и таким образом скрыт от других
 *           Customer (выборка для Storefront использует
 *           {@see Review::scopeApproved()}). Подтверждение автору ≤5 сек
 *           обеспечивается отсутствием тяжёлых операций — это одна
 *           INSERT-операция с минимумом полей.
 */
class ReviewService
{
    /**
     * Создаёт новый отзыв от имени переданного пользователя.
     *
     * Ожидаемые ключи `$data` (после валидации в ReviewFormRequest):
     *  - rating     (int)         — оценка 1..5;
     *  - text       (string)      — текст отзыва;
     *  - kind       (string)      — 'product' или 'shop';
     *  - product_id (int|null)    — id товара (требуется при kind='product').
     *
     * Отзыв всегда сохраняется со статусом «pending» (Requirement 12.5);
     * `rejection_reason` — null до возможного отклонения модератором.
     *
     * @param  array<string, mixed>  $data
     */
    public function submit(User $user, array $data): Review
    {
        $kind = isset($data['kind']) ? (string) $data['kind'] : Review::KIND_PRODUCT;

        $productId = null;
        if ($kind === Review::KIND_PRODUCT && isset($data['product_id'])) {
            $productId = (int) $data['product_id'];
        }

        return Review::create([
            'kind'             => $kind,
            'product_id'       => $productId,
            'user_id'          => $user->id,
            'rating'           => (int) ($data['rating'] ?? 0),
            'text'             => (string) ($data['text'] ?? ''),
            'status'           => Review::STATUS_PENDING,
            'rejection_reason' => null,
        ]);
    }
}
