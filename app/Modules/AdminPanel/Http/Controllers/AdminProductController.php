<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AdminPanel\Http\Requests\ProductFormRequest;
use App\Modules\AdminPanel\Services\ProductImageStorageService;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\OrderItem;
use App\Modules\SEO\Services\SlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * AdminProductController — CRUD товаров (Req 13.1, 13.2, 13.3, 13.4, 13.5,
 * 13.6, 13.11, 13.12, 20.7, 20.8).
 *
 * Доступ: middleware role:administrator.
 */
final class AdminProductController extends Controller
{
    public function __construct(
        private readonly SlugService $slugs,
        private readonly ProductImageStorageService $images,
    ) {
    }

    public function index(Request $request): View
    {
        $products = Product::query()->with('images')->orderByDesc('id')->paginate(20);

        return view('admin.products.index', ['products' => $products]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product'    => new Product(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(ProductFormRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->slugs->ensureUnique(
            $this->slugs->make($data['name']),
            'products',
        );
        $data['is_published'] = (bool) ($data['is_published'] ?? false);
        if ($data['is_published'] && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $photoFiles = $request->getValidPhotos();
        unset($data['photos']);

        /** @var Product $product */
        $product = Product::create($data);

        if ($photoFiles !== []) {
            $this->images->storeMany($product, $photoFiles);
        }

        return redirect()->route('admin.products.index')->with('status', 'Товар создан.');
    }

    public function edit(int $id): View
    {
        $product = Product::query()->with('images')->findOrFail($id);

        return view('admin.products.form', [
            'product'    => $product,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(ProductFormRequest $request, int $id): RedirectResponse
    {
        $product = Product::query()->findOrFail($id);
        $data = $request->validated();

        if ($data['name'] !== $product->name) {
            $data['slug'] = $this->slugs->ensureUnique(
                $this->slugs->make($data['name']),
                'products',
                excludeId: $product->id,
            );
        }

        $data['is_published'] = (bool) ($data['is_published'] ?? false);
        if ($data['is_published'] && $product->published_at === null) {
            $data['published_at'] = now();
        }

        $photoFiles = $request->getValidPhotos();
        unset($data['photos']);

        $product->update($data);

        if ($photoFiles !== []) {
            $this->images->storeMany($product, $photoFiles);
        }

        return redirect()->route('admin.products.index')->with('status', 'Товар обновлён.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $product = Product::query()->findOrFail($id);

        // Req 13.12: запрет удаления при наличии активных заказов.
        $activeOrders = OrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['completed', 'cancelled']))
            ->count();

        if ($activeOrders > 0) {
            return back()->with('error',
                "Нельзя удалить товар: у него есть {$activeOrders} активных заказов. Снимите его с публикации.");
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('status', 'Товар удалён.');
    }
}
