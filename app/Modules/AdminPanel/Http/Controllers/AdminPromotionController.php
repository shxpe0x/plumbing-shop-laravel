<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * AdminPromotionController — CRUD акций (Req 13.9, 13.10).
 *
 * Поля: product_id, kind (temporary|daily), starts_at, ends_at,
 * discount_percent ИЛИ discount_fixed (XOR), is_published.
 *
 * Валидация (Req 13.10):
 *  - ends_at > starts_at;
 *  - discount_percent ∈ [1..99] ИЛИ discount_fixed ∈ [0.01..product.price],
 *    ровно одно из двух (XOR).
 *  - При нарушении — per-field ошибка, сохранение значений формы.
 */
final class AdminPromotionController extends Controller
{
    public function index(): View
    {
        $promotions = Promotion::query()
            ->with('product')
            ->orderByDesc('starts_at')
            ->paginate(50);

        return view('admin.promotions.index', ['promotions' => $promotions]);
    }

    public function create(): View
    {
        return view('admin.promotions.form', [
            'promotion' => new Promotion(),
            'products'  => Product::query()->orderBy('name')->limit(500)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRequest($request);
        Promotion::create($data);
        Cache::flush();

        return redirect()->route('admin.promotions.index')->with('status', 'Акция создана.');
    }

    public function edit(int $id): View
    {
        return view('admin.promotions.form', [
            'promotion' => Promotion::query()->findOrFail($id),
            'products'  => Product::query()->orderBy('name')->limit(500)->get(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $promotion = Promotion::query()->findOrFail($id);
        $data = $this->validateRequest($request);
        $promotion->update($data);
        Cache::flush();

        return redirect()->route('admin.promotions.index')->with('status', 'Акция обновлена.');
    }

    public function destroy(int $id): RedirectResponse
    {
        Promotion::query()->findOrFail($id)->delete();
        Cache::flush();

        return redirect()->route('admin.promotions.index')->with('status', 'Акция удалена.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRequest(Request $request): array
    {
        $rules = [
            'product_id'       => ['nullable', 'integer', 'exists:products,id'],
            'kind'             => ['required', 'in:temporary,daily'],
            'starts_at'        => ['required', 'date'],
            'ends_at'          => ['required', 'date', 'after:starts_at'],
            'discount_percent' => ['nullable', 'integer', 'min:1', 'max:99'],
            'discount_fixed'   => ['nullable', 'numeric', 'min:0.01', 'max:9999999.99'],
            'is_published'     => ['nullable', 'boolean'],
        ];

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules, [
            'ends_at.after' => 'Дата окончания должна быть позже даты начала.',
        ]);

        $validator->after(function (Validator $v) use ($request): void {
            $percent = $request->input('discount_percent');
            $fixed   = $request->input('discount_fixed');

            $hasPercent = $percent !== null && $percent !== '';
            $hasFixed   = $fixed   !== null && $fixed   !== '';

            if (! ($hasPercent xor $hasFixed)) {
                $v->errors()->add('discount_percent',
                    'Укажите ровно одно: процент скидки ИЛИ фиксированную сумму.');
                return;
            }

            // Если задана фиксированная сумма — она не должна превышать цену товара.
            if ($hasFixed && $request->input('product_id')) {
                $product = Product::query()->find($request->input('product_id'));
                if ($product !== null && (float) $fixed > (float) $product->price) {
                    $v->errors()->add('discount_fixed',
                        'Фиксированная скидка не может превышать цену товара ('.$product->price.').');
                }
            }
        });

        $validated = $validator->validate();
        $validated['is_published'] = (bool) ($validated['is_published'] ?? false);

        return $validated;
    }
}
