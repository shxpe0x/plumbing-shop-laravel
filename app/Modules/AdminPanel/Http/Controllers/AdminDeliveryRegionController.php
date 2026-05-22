<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AdminPanel\Models\DeliveryRegion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * AdminDeliveryRegionController — CRUD регионов доставки (Req 16.6, 16.7, 16.8).
 *
 *  - количество регионов 0..1000;
 *  - tariff числовой 0..1 000 000 с 2 знаками после запятой;
 *  - применение на Storefront ≤60 сек через `Cache::flush()`.
 */
final class AdminDeliveryRegionController extends Controller
{
    public const MAX_REGIONS = 1000;

    public function index(): View
    {
        $regions = DeliveryRegion::query()->orderBy('name')->paginate(50);

        return view('admin.delivery-regions.index', ['regions' => $regions]);
    }

    public function create(): View
    {
        if (DeliveryRegion::query()->count() >= self::MAX_REGIONS) {
            return view('admin.delivery-regions.form', [
                'region' => new DeliveryRegion(),
                'limitReached' => true,
            ]);
        }

        return view('admin.delivery-regions.form', [
            'region' => new DeliveryRegion(),
            'limitReached' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (DeliveryRegion::query()->count() >= self::MAX_REGIONS) {
            return back()->with('error', sprintf(
                'Лимит регионов достигнут (%d). Удалите неиспользуемые перед добавлением.',
                self::MAX_REGIONS,
            ));
        }

        $data = $this->validateRequest($request);
        DeliveryRegion::create($data);
        Cache::flush();

        return redirect()->route('admin.delivery-regions.index')->with('status', 'Регион добавлен.');
    }

    public function edit(int $id): View
    {
        return view('admin.delivery-regions.form', [
            'region' => DeliveryRegion::query()->findOrFail($id),
            'limitReached' => false,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $region = DeliveryRegion::query()->findOrFail($id);
        $data = $this->validateRequest($request);
        $region->update($data);
        Cache::flush();

        return redirect()->route('admin.delivery-regions.index')->with('status', 'Регион обновлён.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DeliveryRegion::query()->findOrFail($id)->delete();
        Cache::flush();

        return redirect()->route('admin.delivery-regions.index')->with('status', 'Регион удалён.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRequest(Request $request): array
    {
        return $request->validate([
            'name'              => ['required', 'string', 'min:1', 'max:200'],
            'tariff'            => ['required', 'numeric', 'min:0', 'max:1000000', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'delivery_days_min' => ['nullable', 'integer', 'min:1', 'max:14'],
            'delivery_days_max' => ['nullable', 'integer', 'min:1', 'max:14'],
            'is_active'         => ['nullable', 'boolean'],
        ], [
            'tariff.regex' => 'Тариф должен содержать не более 2 знаков после запятой.',
        ]);
    }
}
