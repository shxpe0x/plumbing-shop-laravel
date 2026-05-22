<?php

declare(strict_types=1);

namespace App\Modules\Review\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Review\Http\Requests\ReviewFormRequest;
use App\Modules\Review\Models\Review;
use App\Modules\Review\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ReviewController — отзывы Storefront (Req 12.1–12.5).
 *
 *  - shopReviewsList — страница «Отзывы» (отзывы о магазине, 10/страница).
 *  - createForProduct/Shop — форма для Registered_User; гость → редирект.
 *  - store — отправка отзыва, статус `pending`, подтверждение автору.
 */
final class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $service)
    {
    }

    public function shopReviewsList(): View
    {
        $reviews = Review::query()
            ->where('kind', Review::KIND_SHOP)
            ->where('status', Review::STATUS_APPROVED)
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('reviews.index', [
            'reviews' => $reviews,
        ]);
    }

    public function createForProduct(Request $request, int $productId)
    {
        if ($request->user() === null) {
            return redirect()->guest(route('auth.login.show'))
                ->with('error', 'Войдите, чтобы оставить отзыв.');
        }

        return view('reviews.create', [
            'kind'      => Review::KIND_PRODUCT,
            'productId' => $productId,
        ]);
    }

    public function createForShop(Request $request)
    {
        if ($request->user() === null) {
            return redirect()->guest(route('auth.login.show'))
                ->with('error', 'Войдите, чтобы оставить отзыв.');
        }

        return view('reviews.create', [
            'kind'      => Review::KIND_SHOP,
            'productId' => null,
        ]);
    }

    public function store(ReviewFormRequest $request): RedirectResponse
    {
        $this->service->submit($request->user(), $request->validated());

        return redirect()->route('reviews.index')
            ->with('status', 'Отзыв отправлен на модерацию. Спасибо!');
    }
}
