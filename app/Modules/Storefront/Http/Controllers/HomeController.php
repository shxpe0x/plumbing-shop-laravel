<?php

declare(strict_types=1);

namespace App\Modules\Storefront\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Banner;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Promotion;
use App\Modules\Content\Models\BlogPost;
use App\Modules\Review\Models\Review;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * HomeController — главная страница Storefront (Req 1.1–1.6).
 *
 * Блоки:
 *  - «Актуальные предложения» (1..12);
 *  - «Новинки» — товары за последние 30 дней (1..12);
 *  - «Акции» — активные акции (1..12); если их нет — блок полностью скрывается;
 *  - «Популярные категории» (1..8);
 *  - «Баннеры» (1..5).
 *
 * Каждый блок изолируется try/catch (Req 1.5), чтобы сбой одного провайдера
 * не валил всю страницу: при ошибке вместо данных передаётся пустой набор и
 * флаг `failed=true`, который рендерится как локальное сообщение об ошибке.
 */
final class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'featured'           => $this->safe(fn () => $this->loadFeatured(), 'featured'),
            'newProducts'        => $this->safe(fn () => $this->loadNew(), 'newProducts'),
            'promotions'         => $this->safe(fn () => $this->loadPromotions(), 'promotions'),
            'popularCategories'  => $this->safe(fn () => $this->loadPopularCategories(), 'popularCategories'),
            'banners'            => $this->safe(fn () => $this->loadBanners(), 'banners'),
            'latestReviews'      => $this->safe(fn () => $this->loadLatestReviews(), 'latestReviews'),
            'latestPosts'        => $this->safe(fn () => $this->loadLatestPosts(), 'latestPosts'),
        ]);
    }

    /**
     * @template T
     * @param  callable(): T  $cb
     * @return array{data: T|array{}, failed: bool}
     */
    private function safe(callable $cb, string $blockKey): array
    {
        try {
            return ['data' => $cb(), 'failed' => false, 'key' => $blockKey];
        } catch (\Throwable $e) {
            report($e);

            return ['data' => [], 'failed' => true, 'key' => $blockKey];
        }
    }

    /**
     * Опубликованные товары с положительным остатком — отдаём 1..12.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Product>
     */
    private function loadFeatured()
    {
        return Product::query()
            ->published()
            ->inStock()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();
    }

    /**
     * Новинки за 30 дней.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Product>
     */
    private function loadNew()
    {
        $threshold = Carbon::now()->subDays(30);

        return Product::query()
            ->published()
            ->where('published_at', '>=', $threshold)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();
    }

    /**
     * Активные акции на текущий момент времени (Req 1.4: при отсутствии
     * блок скрывается полностью).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Promotion>
     */
    private function loadPromotions()
    {
        $now = Carbon::now();

        return Promotion::query()
            ->where('is_published', true)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->orderBy('ends_at')
            ->limit(12)
            ->get();
    }

    /**
     * Популярные категории — топ-уровень (1..8).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Category>
     */
    private function loadPopularCategories()
    {
        return Category::query()
            ->topLevel()
            ->ordered()
            ->limit(8)
            ->get();
    }

    /**
     * Баннеры — публикуемые, до 5.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Banner>
     */
    private function loadBanners()
    {
        return Banner::query()
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }

    /**
     * Последние одобренные отзывы (3 шт.) — превью на главной.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Review>
     */
    private function loadLatestReviews()
    {
        return Review::query()
            ->approved()
            ->with('user')
            ->latest('created_at')
            ->limit(3)
            ->get();
    }

    /**
     * Последние опубликованные статьи блога (3 шт.) — превью на главной.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, BlogPost>
     */
    private function loadLatestPosts()
    {
        return BlogPost::query()
            ->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', Carbon::now())
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();
    }
}
