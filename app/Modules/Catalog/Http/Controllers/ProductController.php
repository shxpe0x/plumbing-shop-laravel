<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Review\Models\Review;
use Illuminate\View\View;

/**
 * ProductController — карточка товара (Requirements 4.1–4.7).
 *
 * Рендерит:
 *  - заголовок, артикул, бренд, описание, цену, остаток (Req 4.1);
 *  - селектор количества при stock > 0 (Req 4.2), статус «Нет в наличии» (4.6);
 *  - блок отзывов: количество, средний рейтинг, страница до 10 одобренных (4.7).
 */
final class ProductController extends Controller
{
    public function show(string $slug): View
    {
        /** @var Product|null $product */
        $product = Product::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with(['images', 'attrs', 'category', 'subcategory', 'activePromotion'])
            ->first();

        if ($product === null) {
            abort(404);
        }

        // Отзывы товара (Req 4.7): только approved, постранично по 10.
        $reviews = Review::query()
            ->where('kind', Review::KIND_PRODUCT)
            ->where('product_id', $product->id)
            ->where('status', Review::STATUS_APPROVED)
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'reviews_page');

        $reviewsCount = Review::query()
            ->where('kind', Review::KIND_PRODUCT)
            ->where('product_id', $product->id)
            ->where('status', Review::STATUS_APPROVED)
            ->count();

        $avgRating = (float) Review::query()
            ->where('kind', Review::KIND_PRODUCT)
            ->where('product_id', $product->id)
            ->where('status', Review::STATUS_APPROVED)
            ->avg('rating');

        return view('catalog.product', [
            'product'      => $product,
            'reviews'      => $reviews,
            'reviewsCount' => $reviewsCount,
            'avgRating'    => $avgRating,
        ]);
    }
}
