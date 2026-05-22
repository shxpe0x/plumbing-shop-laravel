<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use Illuminate\View\View;

/**
 * AdminDashboardController — главная админ-панели.
 */
final class AdminDashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'productsCount' => Product::query()->count(),
            'ordersCount'   => Order::query()->count(),
            'newOrders'     => Order::query()->where('status', Order::STATUS_NEW)->count(),
        ]);
    }
}
