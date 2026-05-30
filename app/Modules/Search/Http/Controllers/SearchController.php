<?php

declare(strict_types=1);

namespace App\Modules\Search\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * SearchController — поиск по сайту (Req 9.1–9.6).
 *
 *  - GET /search/suggest?q=...   AJAX-подсказки (≤10 элементов).
 *  - GET /search?q=...           страница результатов с пагинацией по 24.
 *
 * Регистронезависимый поиск по подстроке в полях `name | sku | brand`.
 * Используется LIKE с LOWER() — работает в SQLite и MySQL без FULLTEXT.
 */
final class SearchController extends Controller
{
    public const PER_PAGE = 24;
    public const SUGGEST_LIMIT = 10;
    public const MIN_QUERY_LENGTH = 2;
    public const MAX_QUERY_LENGTH = 100;

    public function suggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < self::MIN_QUERY_LENGTH || mb_strlen($q) > self::MAX_QUERY_LENGTH) {
            return response()->json(['items' => []]);
        }

        $items = $this->buildQuery($q)
            ->limit(self::SUGGEST_LIMIT)
            ->get(['id', 'name', 'sku', 'brand', 'slug', 'price']);

        return response()->json([
            'items' => $items->map(fn (Product $p) => [
                'id'    => $p->id,
                'name'  => $p->name,
                'sku'   => $p->sku,
                'brand' => $p->brand,
                'slug'  => $p->slug,
                'price' => $p->price,
                'url'   => '/product/'.$p->slug,
            ])->all(),
        ]);
    }

    public function results(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $products = null;
        if (mb_strlen($q) >= self::MIN_QUERY_LENGTH && mb_strlen($q) <= self::MAX_QUERY_LENGTH) {
            $products = $this->buildQuery($q)
                ->orderBy('name')
                ->paginate(self::PER_PAGE)
                ->appends(['q' => $q]);
        }

        return view('search.results', [
            'q'        => $q,
            'products' => $products,
        ]);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Product>
     */
    private function buildQuery(string $q): \Illuminate\Database\Eloquent\Builder
    {
        // Экранируем спецсимволы LIKE: «%» и «_» иначе превращают любую
        // строку в шаблон, охватывающий каталог целиком ("100%" → "%100%%").
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($q));
        $needle  = '%'.$escaped.'%';

        return Product::query()
            ->where('is_published', true)
            ->where(function ($qb) use ($needle): void {
                $qb->whereRaw('LOWER(name) LIKE ?', [$needle])
                   ->orWhereRaw('LOWER(sku) LIKE ?', [$needle])
                   ->orWhereRaw('LOWER(brand) LIKE ?', [$needle]);
            });
    }
}
