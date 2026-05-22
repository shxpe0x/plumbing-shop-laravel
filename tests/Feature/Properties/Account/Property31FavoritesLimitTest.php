<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 31: Избранное — лимит 200
// Validates: Requirements 8.5

namespace Tests\Feature\Properties\Account;

use App\Models\User;
use App\Modules\Account\Http\Controllers\AccountController;
use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Тест проверяет, что после любой последовательности «добавить N товаров»
 * (как через первое попадание, так и через границу 200) количество
 * элементов в `favorites` не превосходит 200, а 201-й попытается отклониться.
 */
final class Property31FavoritesLimitTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_favorites_count_per_user_never_exceeds_200(): void
    {
        // Один user, один пул из 220 товаров — переиспользуем во всех итерациях.
        $user = User::factory()->create();
        $products = Product::factory()->count(220)->create();
        $productIds = $products->pluck('id')->all();

        $controller = $this->app->make(AccountController::class);

        $this
            ->forAll(Generator\choose(0, 215))
            ->then(function (int $target) use ($user, $productIds, $controller): void {
                DB::table('favorites')->where('user_id', $user->id)->delete();

                // Прямой вызов action-метода без HTTP-стека.
                for ($i = 0; $i < $target; $i++) {
                    $request = Request::create('/account/favorites', 'POST', [
                        'product_id' => $productIds[$i],
                    ]);
                    $request->setUserResolver(fn () => $user);
                    $request->setLaravelSession($this->app['session.store']);
                    $controller->addFavorite($request);
                }

                $count = DB::table('favorites')->where('user_id', $user->id)->count();
                $this->assertLessThanOrEqual(200, $count,
                    "Лимит 200 нарушен: {$count} (target {$target})");

                if ($target > 200) {
                    $this->assertSame(200, $count,
                        "При попытке добавить {$target} (>200) должно остаться ровно 200, получили {$count}");
                } else {
                    $this->assertSame($target, $count,
                        "При target={$target} ожидалось ровно столько записей");
                }
            });
    }
}
