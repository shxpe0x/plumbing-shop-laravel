<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * CatalogQueryService — чтение каталога: список товаров категории
 * с применением фильтров, сортировки и пагинации.
 *
 * Требования:
 *  - 3.3 фильтры (диапазон цены + множественный выбор по бренду, материалу,
 *    цвету, типу установки, наличию).
 *  - 3.4 четыре варианта сортировки.
 *  - 3.5 ≤ 2 сек при ≤ 1000 результатов — обеспечивается составными
 *    индексами `(stock, is_published)`, `category_id`, `brand`, `price`,
 *    `is_published` (миграция 2025_01_15_000002).
 *  - 3.6 пагинация по 24, страница категории включает все её подкатегории.
 *  - 3.7, 3.8, 3.9 — обработка пустого результата, валидация диапазона цены
 *    и сброс фильтров делегированы в `FilterSet` и контроллер.
 */
final class CatalogQueryService
{
    /** Размер страницы каталога/результатов поиска (Requirements 3.6, 9.4). */
    public const PER_PAGE = 24;

    /**
     * Запрос товаров.
     *
     * @param  int|null  $categoryId  идентификатор категории; null — каталог
     *                                целиком (например, главная страница).
     */
    public function query(
        ?int $categoryId,
        FilterSet $filters,
        SortOption $sort,
        int $page = 1,
        int $perPage = self::PER_PAGE,
        ?string $searchTerm = null,
    ): LengthAwarePaginator {
        $query = Product::query()->published();

        if ($categoryId !== null) {
            $ids = $this->categoryIdsTree($categoryId);
            $query->where(function (Builder $q) use ($ids): void {
                $q->whereIn('category_id', $ids)
                  ->orWhereIn('subcategory_id', $ids);
            });
        }

        $this->applyFilters($query, $filters);
        $this->applySearch($query, $searchTerm);
        $this->applySort($query, $sort);

        return $query->paginate(
            perPage: max(1, $perPage),
            columns: ['*'],
            pageName: 'page',
            page: max(1, $page),
        );
    }

    /**
     * Регистронезависимый поиск по подстроке в name/sku/brand.
     * После trim требуется длина ≥ 2 (соответствует Req 9.5).
     *
     * @param  Builder<Product>  $query
     */
    private function applySearch(Builder $query, ?string $searchTerm): void
    {
        if ($searchTerm === null) {
            return;
        }

        $term = trim($searchTerm);
        if (mb_strlen($term) < 2) {
            return;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower($term)).'%';
        $query->where(function (Builder $q) use ($like): void {
            $q->whereRaw('LOWER(name) LIKE ?', [$like])
              ->orWhereRaw('LOWER(sku) LIKE ?', [$like])
              ->orWhereRaw('LOWER(brand) LIKE ?', [$like]);
        });
    }

    /**
     * Идентификаторы выбранной категории и всех её прямых подкатегорий.
     * Запрос «один SELECT» — индекс по `parent_id` уже есть в миграции.
     *
     * @return list<int>
     */
    private function categoryIdsTree(int $categoryId): array
    {
        /** @var list<int> $children */
        $children = Category::query()
            ->where('parent_id', $categoryId)
            ->pluck('id')
            ->all();

        return [$categoryId, ...$children];
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applyFilters(Builder $query, FilterSet $filters): void
    {
        if ($filters->priceMin !== null) {
            $query->where('price', '>=', $filters->priceMin);
        }
        if ($filters->priceMax !== null) {
            $query->where('price', '<=', $filters->priceMax);
        }

        if ($filters->brands !== []) {
            $query->whereIn('brand', $filters->brands);
        }
        if ($filters->materials !== []) {
            $query->whereIn('material', $filters->materials);
        }
        if ($filters->colors !== []) {
            $query->whereIn('color', $filters->colors);
        }
        if ($filters->installTypes !== []) {
            $query->whereIn('install_type', $filters->installTypes);
        }
        if ($filters->availability !== []) {
            $query->whereIn('availability', $filters->availability);
        }

        if ($filters->query !== null) {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $filters->query) . '%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('brand', 'like', $like);
            });
        }
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applySort(Builder $query, SortOption $sort): void
    {
        match ($sort) {
            SortOption::Popularity => $this->applyPopularitySort($query),
            SortOption::Newest     => $query
                ->orderByDesc('published_at')
                ->orderByDesc('id'),
            SortOption::PriceAsc   => $query
                ->orderBy('price')
                ->orderBy('id'),
            SortOption::PriceDesc  => $query
                ->orderByDesc('price')
                ->orderByDesc('id'),
        };
    }

    /**
     * Популярность — суммарное количество проданных единиц по подтверждённым
     * заказам (всё, кроме «отменён»). Подзапрос даёт стабильный детерминированный
     * порядок и опирается на индекс `order_items.product_id`.
     *
     * @param  Builder<Product>  $query
     */
    private function applyPopularitySort(Builder $query): void
    {
        $subQuery = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereColumn('oi.product_id', 'products.id')
            ->where('o.status', '<>', 'cancelled')
            ->selectRaw('COALESCE(SUM(oi.qty), 0)');

        $query
            ->orderByDesc($subQuery)
            ->orderByDesc('id');
    }
}
