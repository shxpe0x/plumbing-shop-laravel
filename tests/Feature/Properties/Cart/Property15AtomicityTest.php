<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 15: Карточка товара — атомарность сбоя добавления в корзину
// Validates: Requirements 4.5

namespace Tests\Feature\Properties\Cart;

use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use DomainException;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property15AtomicityTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_failed_add_does_not_modify_cart_state(): void
    {
        $service = $this->app->make(CartService::class);

        $this
            ->forAll(Generator\elements(['unpublished', 'zero_stock', 'unknown_id']))
            ->then(function (string $scenario) use ($service): void {
                $service->clear();

                // Положим в корзину 1 валидный товар (baseline-снимок).
                $valid = Product::factory()->create([
                    'is_published' => true,
                    'stock'        => 5,
                ]);
                $service->add($valid->id, 1);

                $beforeItems = $service->get()->fresh('items')->items->count();
                $beforeSum = $service->get()->fresh('items')->subtotal();

                $thrown = false;
                try {
                    if ($scenario === 'unpublished') {
                        $bad = Product::factory()->create(['is_published' => false, 'stock' => 5]);
                        $service->add($bad->id, 1);
                    } elseif ($scenario === 'zero_stock') {
                        $bad = Product::factory()->create(['is_published' => true, 'stock' => 0]);
                        $service->add($bad->id, 1);
                    } else {
                        $service->add(999_999_999, 1);
                    }
                } catch (DomainException) {
                    $thrown = true;
                }

                $this->assertTrue($thrown, "сценарий {$scenario}: ожидался DomainException");

                $afterItems = $service->get()->fresh('items')->items->count();
                $afterSum = $service->get()->fresh('items')->subtotal();
                $this->assertSame($beforeItems, $afterItems, 'количество позиций изменилось');
                $this->assertSame($beforeSum, $afterSum, 'сумма корзины изменилась');
            });
    }
}
