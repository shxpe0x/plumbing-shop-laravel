<?php

use App\Modules\Account\Http\Controllers\AccountController;
use App\Modules\AdminPanel\Http\Controllers\AdminAnalyticsController;
use App\Modules\AdminPanel\Http\Controllers\AdminBannerController;
use App\Modules\AdminPanel\Http\Controllers\AdminCategoryController;
use App\Modules\AdminPanel\Http\Controllers\AdminContentController;
use App\Modules\AdminPanel\Http\Controllers\AdminDashboardController;
use App\Modules\AdminPanel\Http\Controllers\AdminDeliveryRegionController;
use App\Modules\AdminPanel\Http\Controllers\AdminOrderController;
use App\Modules\AdminPanel\Http\Controllers\AdminProductController;
use App\Modules\AdminPanel\Http\Controllers\AdminPromotionController;
use App\Modules\AdminPanel\Http\Controllers\AdminSettingsController;
use App\Modules\AdminPanel\Http\Controllers\AdminUserController;
use App\Modules\Auth\Http\Controllers\AuthController;
use App\Modules\Cart\Http\Controllers\CartController;
use App\Modules\Catalog\Http\Controllers\CatalogController;
use App\Modules\Catalog\Http\Controllers\ProductController;
use App\Modules\Content\Http\Controllers\BlogController;
use App\Modules\Feedback\Http\Controllers\FeedbackController;
use App\Modules\Order\Http\Controllers\CheckoutController;
use App\Modules\Review\Http\Controllers\ReviewController;
use App\Modules\Search\Http\Controllers\SearchController;
use App\Modules\Storefront\Http\Controllers\HomeController;
use App\Modules\Storefront\Http\Controllers\StaticPagesController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Storefront — публичная часть Plumbing.Shop
|--------------------------------------------------------------------------
*/

// Главная (Req 1.1–1.6)
Route::get('/', HomeController::class)->name('home');

// Каталог (Req 3.1–3.9)
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog/{slug}', [CatalogController::class, 'index'])->name('catalog.category');

// Карточка товара (Req 4.1–4.7)
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('catalog.product');

// Скрытая техническая страница (только локально). Нет ссылок в UI,
// noindex/nofollow + Disallow в robots.txt. Регистрируется только при
// APP_ENV=local, чтобы не утечь в прод.
if (app()->environment('local')) {
    Route::get('/__dev/overview', static function () {
        return response()
            ->view('dev.overview')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    })->name('dev.overview');
}

// Поиск (Req 9.1–9.6)
Route::get('/search', [SearchController::class, 'results'])->name('search.results');
Route::get('/search/suggest', [SearchController::class, 'suggest'])
    ->name('search.suggest')
    ->middleware('throttle:public-search');

// Информационные страницы (Req 11.1–11.6)
Route::get('/about', [StaticPagesController::class, 'about'])->name('static.about');
Route::get('/delivery', [StaticPagesController::class, 'delivery'])->name('static.delivery');
Route::get('/warranty', [StaticPagesController::class, 'warranty'])->name('static.warranty');
Route::get('/contacts', [StaticPagesController::class, 'contacts'])->name('static.contacts');

// Блог (Req 11.7–11.9)
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Отзывы (Req 12.1–12.5)
Route::get('/reviews', [ReviewController::class, 'shopReviewsList'])->name('reviews.index');
Route::get('/reviews/create/shop', [ReviewController::class, 'createForShop'])->name('reviews.create.shop');
Route::get('/reviews/create/product/{productId}', [ReviewController::class, 'createForProduct'])
    ->whereNumber('productId')->name('reviews.create.product');
Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store')->middleware('auth');

// Обратная связь (Req 10.1–10.8, 11.4)
Route::get('/callback', [FeedbackController::class, 'showCallback'])->name('feedback.callback');
Route::post('/feedback', [FeedbackController::class, 'submit'])
    ->name('feedback.contact')
    ->middleware('throttle:feedback');

// Корзина (Req 5.1–5.8)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'add'])->name('cart.items.add');
Route::patch('/cart/items/{itemId}', [CartController::class, 'updateQty'])
    ->whereNumber('itemId')->name('cart.items.update');
Route::delete('/cart/items/{itemId}', [CartController::class, 'remove'])
    ->whereNumber('itemId')->name('cart.items.remove');

// Оформление заказа (Req 6.1–6.8)
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'place'])->name('checkout.place');
Route::get('/checkout/confirm/{number}', [CheckoutController::class, 'confirm'])->name('checkout.confirm');

/*
|--------------------------------------------------------------------------
| Аутентификация (Req 7.1–7.10, 18.6, 20.6, 20.9)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('auth.register.show');
    Route::post('/register', [AuthController::class, 'register'])
        ->name('auth.register')
        ->middleware('throttle:register');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('auth.login.show');
    Route::post('/login', [AuthController::class, 'login'])
        ->name('auth.login')
        ->middleware('throttle:login-form');

    Route::get('/password/forgot', [AuthController::class, 'showPasswordResetRequest'])
        ->name('auth.password.request.show');
    Route::post('/password/forgot', [AuthController::class, 'requestPasswordReset'])
        ->name('auth.password.request')
        ->middleware('throttle:password-reset-request');

    Route::get('/password/reset', [AuthController::class, 'showPasswordResetForm'])
        ->name('auth.password.reset.show');
    Route::post('/password/reset', [AuthController::class, 'confirmPasswordReset'])
        ->name('auth.password.reset')
        ->middleware('throttle:password-reset-confirm');

    Route::get('/email/verify', [AuthController::class, 'verifyEmail'])->name('auth.email.verify');
});

// login alias for redirects from middleware
Route::redirect('/login-required', '/login');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')->name('auth.logout');

/*
|--------------------------------------------------------------------------
| Личный кабинет (Req 8.1–8.8)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->prefix('account')->name('account.')->group(function (): void {
    Route::get('/', [AccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/orders', [AccountController::class, 'orders'])->name('orders');
    Route::post('/orders/{orderId}/cancel', [AccountController::class, 'cancelOrder'])
        ->whereNumber('orderId')->name('orders.cancel');
    Route::get('/favorites', [AccountController::class, 'favorites'])->name('favorites');
    Route::post('/favorites', [AccountController::class, 'addFavorite'])->name('favorites.add');
    Route::delete('/favorites/{productId}', [AccountController::class, 'removeFavorite'])
        ->whereNumber('productId')->name('favorites.remove');
    Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
    Route::post('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
});

/*
|--------------------------------------------------------------------------
| Admin Panel (Req 13–18)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:administrator,content_manager'])
    ->prefix('admin')->name('admin.')->group(function (): void {

    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Контент — доступен и Content_Manager (Req 15)
    Route::get('/pages', [AdminContentController::class, 'pagesIndex'])->name('pages.index');
    Route::get('/pages/{slug}/edit', [AdminContentController::class, 'pageEdit'])->name('pages.edit');
    Route::put('/pages/{slug}', [AdminContentController::class, 'pageUpdate'])->name('pages.update');

    Route::get('/blog', [AdminContentController::class, 'blogIndex'])->name('blog.index');
    Route::get('/blog/create', [AdminContentController::class, 'blogCreate'])->name('blog.create');
    Route::post('/blog', [AdminContentController::class, 'blogStore'])->name('blog.store');
    Route::get('/blog/{id}/edit', [AdminContentController::class, 'blogEdit'])->whereNumber('id')->name('blog.edit');
    Route::put('/blog/{id}', [AdminContentController::class, 'blogUpdate'])->whereNumber('id')->name('blog.update');
    Route::delete('/blog/{id}', [AdminContentController::class, 'blogDestroy'])->whereNumber('id')->name('blog.destroy');

    Route::get('/reviews', [AdminContentController::class, 'reviewsIndex'])->name('reviews.index');
    Route::post('/reviews/{id}/approve', [AdminContentController::class, 'reviewApprove'])->whereNumber('id')->name('reviews.approve');
    Route::post('/reviews/{id}/reject', [AdminContentController::class, 'reviewReject'])->whereNumber('id')->name('reviews.reject');
    Route::delete('/reviews/{id}', [AdminContentController::class, 'reviewDelete'])->whereNumber('id')->name('reviews.delete');
});

// Admin-only (Req 13, 14, 16, 17, 18)
Route::middleware(['auth', 'role:administrator'])
    ->prefix('admin')->name('admin.')->group(function (): void {

    // Каталог
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('/products/{id}/edit', [AdminProductController::class, 'edit'])->whereNumber('id')->name('products.edit');
    Route::put('/products/{id}', [AdminProductController::class, 'update'])->whereNumber('id')->name('products.update');
    Route::delete('/products/{id}', [AdminProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');

    // Категории
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [AdminCategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{id}/edit', [AdminCategoryController::class, 'edit'])->whereNumber('id')->name('categories.edit');
    Route::put('/categories/{id}', [AdminCategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
    Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');

    // Баннеры
    Route::get('/banners', [AdminBannerController::class, 'index'])->name('banners.index');
    Route::get('/banners/create', [AdminBannerController::class, 'create'])->name('banners.create');
    Route::post('/banners', [AdminBannerController::class, 'store'])->name('banners.store');
    Route::get('/banners/{id}/edit', [AdminBannerController::class, 'edit'])->whereNumber('id')->name('banners.edit');
    Route::put('/banners/{id}', [AdminBannerController::class, 'update'])->whereNumber('id')->name('banners.update');
    Route::delete('/banners/{id}', [AdminBannerController::class, 'destroy'])->whereNumber('id')->name('banners.destroy');

    // Акции
    Route::get('/promotions', [AdminPromotionController::class, 'index'])->name('promotions.index');
    Route::get('/promotions/create', [AdminPromotionController::class, 'create'])->name('promotions.create');
    Route::post('/promotions', [AdminPromotionController::class, 'store'])->name('promotions.store');
    Route::get('/promotions/{id}/edit', [AdminPromotionController::class, 'edit'])->whereNumber('id')->name('promotions.edit');
    Route::put('/promotions/{id}', [AdminPromotionController::class, 'update'])->whereNumber('id')->name('promotions.update');
    Route::delete('/promotions/{id}', [AdminPromotionController::class, 'destroy'])->whereNumber('id')->name('promotions.destroy');

    // Регионы доставки
    Route::get('/delivery-regions', [AdminDeliveryRegionController::class, 'index'])->name('delivery-regions.index');
    Route::get('/delivery-regions/create', [AdminDeliveryRegionController::class, 'create'])->name('delivery-regions.create');
    Route::post('/delivery-regions', [AdminDeliveryRegionController::class, 'store'])->name('delivery-regions.store');
    Route::get('/delivery-regions/{id}/edit', [AdminDeliveryRegionController::class, 'edit'])->whereNumber('id')->name('delivery-regions.edit');
    Route::put('/delivery-regions/{id}', [AdminDeliveryRegionController::class, 'update'])->whereNumber('id')->name('delivery-regions.update');
    Route::delete('/delivery-regions/{id}', [AdminDeliveryRegionController::class, 'destroy'])->whereNumber('id')->name('delivery-regions.destroy');

    // Заказы
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [AdminOrderController::class, 'show'])->whereNumber('id')->name('orders.show');
    Route::post('/orders/{id}/status', [AdminOrderController::class, 'updateStatus'])->whereNumber('id')->name('orders.status');

    // Пользователи
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{id}', [AdminUserController::class, 'show'])->whereNumber('id')->name('users.show');
    Route::post('/users/{id}/note', [AdminUserController::class, 'updateNote'])->whereNumber('id')->name('users.note');
    Route::post('/users/{id}/role', [AdminUserController::class, 'updateRole'])->whereNumber('id')->name('users.role');
    Route::post('/users/{id}/deactivate', [AdminUserController::class, 'deactivate'])->whereNumber('id')->name('users.deactivate');
    Route::post('/users/{id}/activate', [AdminUserController::class, 'activate'])->whereNumber('id')->name('users.activate');

    // Настройки
    Route::get('/settings', [AdminSettingsController::class, 'show'])->name('settings.show');
    Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');

    // Аналитика
    Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
});

/*
|--------------------------------------------------------------------------
| SEO — sitemap.xml и robots.txt (Req 21.4, 21.5, 21.6)
|--------------------------------------------------------------------------
*/

Route::get('/sitemap.xml', function () {
    $disk = Storage::disk('local');
    $relative = App\Modules\SEO\Services\SitemapService::STORAGE_DIRECTORY
        .'/'.App\Modules\SEO\Services\SitemapService::INDEX_FILE;

    if (! $disk->exists($relative)) {
        abort(404);
    }

    return response()->stream(
        function () use ($disk, $relative) {
            $stream = $disk->readStream($relative);
            if ($stream !== null) {
                fpassthru($stream);
                fclose($stream);
            }
        },
        200,
        ['Content-Type' => 'application/xml; charset=UTF-8'],
    );
});

Route::get('/robots.txt', function () {
    $sitemapUrl = rtrim((string) config('app.url'), '/').'/sitemap.xml';

    $body = "User-agent: *\n"
        ."Disallow: /admin\n"
        ."Disallow: /account\n"
        ."Disallow: /cart\n"
        ."Disallow: /checkout\n"
        ."Disallow: /search\n"
        ."Disallow: /__dev\n"
        ."Allow: /\n"
        ."\n"
        ."Sitemap: {$sitemapUrl}\n";

    return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
});
