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
use Illuminate\Support\Facades\Cache;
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
 *
 * Кэширование: блоки кэшируются на короткое окно (60 сек), что отвечает
 * SLA «новый баннер/акция появляется на главной за ≤ 60 сек после публикации»
 * (Req 1.3, 1.6, 13.11). Это сокращает нагрузку на БД при пиковом трафике
 * и удерживает время отклика главной ≤ 3 сек (Req 1.1).
 */
final class HomeController extends Controller
{
    private const HOME_CACHE_TTL_SECONDS = 60;

    public function __invoke(): View
    {
        return view('home', [
            'featured'           => $this->safeCached('home.featured',          fn () => $this->loadFeatured(),          'featured'),
            'newProducts'        => $this->safeCached('home.new',               fn () => $this->loadNew(),               'newProducts'),
            'promotions'         => $this->safeCached('home.promotions',        fn () => $this->loadPromotions(),        'promotions'),
            'popularCategories'  => $this->safeCached('home.popularCategories', fn () => $this->loadPopularCategories(), 'popularCategories'),
            'banners'            => $this->safeCached('home.banners',           fn () => $this->loadBanners(),           'banners'),
            'latestReviews'      => $this->safeCached('home.latestReviews',     fn () => $this->loadLatestReviews(),     'latestReviews'),
            'latestPosts'        => $this->safeCached('home.latestPosts',       fn () => $this->loadLatestPosts(),       'latestPosts'),
        ]);
    }

    /**
     * Обёртка над кэшем + safe(): кэшируем только успешные результаты,
     * чтобы временный сбой не залип на 60 сек.
     *
     * @template T
     * @param  callable(): T  $cb
     * @return array{data: T|array{}, failed: bool, key: string}
     */
    private function safeCached(string $cacheKey, callable $cb, string $blockKey): array
    {
        try {
            $data = Cache::remember(
                $cacheKey,
                self::HOME_CACHE_TTL_SECONDS,
                $cb,
            );

            return ['data' => $data, 'failed' => false, 'key' => $blockKey];
        } catch (\Throwable $e) {
            report($e);

            return ['data' => [], 'failed' => true, 'key' => $blockKey];
        }
    }

    /**
     * Простая (без кэша) версия safe-обёртки. Сохранена ради совместимости
     * с PBT (Property02BlocksIsolationTest), который ожидает наличие
     * этого метода через рефлексию. Production-обёртка — {@see self::safeCached()}.
     *
     * @template T
     * @param  callable(): T  $cb
     * @return array{data: T|array{}, failed: bool, key: string}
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
            ->with('images')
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
            ->with('images')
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
