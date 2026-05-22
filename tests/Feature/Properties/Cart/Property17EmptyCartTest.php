<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 17: Корзина — пустое состояние
// Validates: Requirements 5.5

namespace Tests\Feature\Properties\Cart;

use App\Modules\Cart\Services\CartService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property17EmptyCartTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_empty_cart_renders_empty_message_and_link_to_catalog(): void
    {
        $this
            ->forAll(Generator\elements(['/cart']))
            ->then(function (string $url): void {
                /** @var CartService $cart */
                $cart = $this->app->make(CartService::class);
                $cart->clear();

                $resp = $this->get($url);
                $resp->assertStatus(200);
                $resp->assertSee('Корзина пуста');
                $resp->assertSee('catalog'); // ссылка на каталог
            });
    }
}
