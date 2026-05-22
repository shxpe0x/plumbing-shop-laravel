<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\SEO\Services\SlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * AdminCategoryController — CRUD категорий каталога.
 *
 * Покрытие требований:
 *  - 13.7  — поля категории: name (1..100), parent_id (nullable, FK),
 *            sort_order, уникальность `(parent_id, name)`.
 *  - 13.8  — запрет удаления при наличии связанных товаров с указанием
 *            количества; предложение «снять товары с публикации или
 *            перенести в другую категорию».
 *  - 13.11 — после сохранения изменения отражаются на Storefront ≤60 сек
 *            (event-driven инвалидация кэша главной).
 */
final class AdminCategoryController extends Controller
{
    public function __construct(private readonly SlugService $slugs)
    {
    }

    public function index(Request $request): View
    {
        $level = $request->query('level');

        $query = Category::query()->with('parent')->orderBy('parent_id')->orderBy('position');

        if ($level === 'top') {
            $query->whereNull('parent_id');
        } elseif ($level === 'sub') {
            $query->whereNotNull('parent_id');
        }

        $categories = $query->paginate(50)->appends($request->query());

        return view('admin.categories.index', [
            'categories' => $categories,
            'level'      => $level,
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(),
            'parents'  => Category::query()->whereNull('parent_id')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validate($request);
        $data['slug'] = $this->slugs->ensureUnique($this->slugs->make($data['name']), 'categories');

        Category::create($data);
        $this->invalidateCache();

        return redirect()->route('admin.categories.index')->with('status', 'Категория создана.');
    }

    public function edit(int $id): View
    {
        $category = Category::query()->findOrFail($id);

        return view('admin.categories.form', [
            'category' => $category,
            'parents'  => Category::query()
                ->whereNull('parent_id')
                ->where('id', '!=', $category->id)
                ->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $category = Category::query()->findOrFail($id);
        $data = $this->validate($request, $category->id);

        if ($data['name'] !== $category->name) {
            $data['slug'] = $this->slugs->ensureUnique(
                $this->slugs->make($data['name']),
                'categories',
                excludeId: $category->id,
            );
        }

        $category->update($data);
        $this->invalidateCache();

        return redirect()->route('admin.categories.index')->with('status', 'Категория обновлена.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $category = Category::query()->findOrFail($id);

        // Req 13.8: отказ при наличии связанных товаров.
        $productsCount = Product::query()
            ->where('category_id', $category->id)
            ->orWhere('subcategory_id', $category->id)
            ->count();

        if ($productsCount > 0) {
            return back()->with('error', sprintf(
                'Невозможно удалить: к категории привязано %d товаров. Снимите товары с публикации или перенесите в другую категорию.',
                $productsCount,
            ));
        }

        // Также отказ при наличии подкатегорий, чтобы не остались сироты.
        $childrenCount = Category::query()->where('parent_id', $category->id)->count();
        if ($childrenCount > 0) {
            return back()->with('error', sprintf(
                'Невозможно удалить: у категории %d подкатегорий. Удалите или перенесите их.',
                $childrenCount,
            ));
        }

        $category->delete();
        $this->invalidateCache();

        return redirect()->route('admin.categories.index')->with('status', 'Категория удалена.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validate(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'min:1',
                'max:100',
                Rule::unique('categories')
                    ->where(fn ($q) => $q->where('parent_id', $request->input('parent_id') ?: null))
                    ->ignore($id),
            ],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'position'  => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'name.unique' => 'Категория с таким названием уже существует на этом уровне.',
        ]);
    }

    private function invalidateCache(): void
    {
        // Req 13.11 / 1.6: применение изменений на Storefront ≤60 сек.
        Cache::flush();
    }
}
