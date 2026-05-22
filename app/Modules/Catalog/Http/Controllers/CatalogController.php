<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CatalogQueryService;
use App\Modules\Catalog\Services\FilterSet;
use App\Modules\Catalog\Services\SortOption;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CatalogController — список товаров (общий каталог и страницы категорий).
 * Покрывает Requirements 3.3–3.9, 1.2.
 *
 * Маршруты:
 *  - GET /catalog                — все опубликованные товары (без категории).
 *  - GET /catalog/{slug}         — категория и её подкатегории.
 *
 * Параметры query:
 *  - sort = popularity|newest|price_asc|price_desc
 *  - pmin, pmax — целые числа 0..9 999 999 (Req 3.8).
 *  - brands, materials, colors, installTypes, availability — CSV или массивы.
 *  - page — целое число пагинации.
 */
final class CatalogController extends Controller
{
    public function __construct(private readonly CatalogQueryService $service)
    {
    }

    public function index(Request $request, ?string $slug = null): View
    {
        $sort = SortOption::fromString($request->query('sort'));
        $page = max(1, (int) $request->query('page', 1));

        $category = null;
        if ($slug !== null && $slug !== '') {
            $category = Category::query()->where('slug', $slug)->first();
            if ($category === null) {
                abort(404);
            }
        }

        $filterError = null;
        try {
            $filters = FilterSet::fromRequest($request->query());
        } catch (\InvalidArgumentException $e) {
            $filterError = $e->getMessage();
            $filters = FilterSet::empty();
        }

        $products = $this->service->query(
            categoryId: $category?->id,
            filters: $filters,
            sort: $sort,
            page: $page,
            searchTerm: $request->query('q') !== null ? (string) $request->query('q') : null,
        );

        // Eager-load обложек для рендера карточек.
        $products->load('images');

        // Для query-string в пагинации сохраняем все параметры
        $products->appends($request->query());

        // Боковая панель: список верхнего уровня для навигации
        $topCategories = Category::query()->topLevel()->ordered()->get();

        return view('catalog.index', [
            'category'      => $category,
            'topCategories' => $topCategories,
            'products'      => $products,
            'filters'       => $filters,
            'sort'          => $sort,
            'filterError'   => $filterError,
        ]);
    }
}
