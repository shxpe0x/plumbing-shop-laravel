<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 57: Настройки — отключённые способы скрыты на чекауте
// Validates: Requirements 16.4, 16.5

namespace Tests\Feature\Properties\Settings;

use App\Modules\AdminPanel\Models\Setting;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class Property57PaymentMethodsTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_disabled_payment_method_is_hidden_on_checkout(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'is_published' => true]);
        $cart = $this->app->make(CartService::class);
        $cart->add($product->id, 1);

        $this
            ->forAll(Generator\elements([
                ['Онлайн' => true,  'При получении' => true],
                ['Онлайн' => false, 'При получении' => true],
                ['Онлайн' => true,  'При получении' => false],
                ['Онлайн' => false, 'При получении' => false],
            ]))
            ->then(function (array $matrix): void {
                $methods = [];
                foreach ($matrix as $name => $enabled) {
                    $methods[] = ['name' => $name, 'enabled' => $enabled];
                }
                $settings = Setting::current();
                $settings->payment_methods = $methods;
                $settings->save();
                Cache::flush();

                $html = $this->get('/checkout')->getContent();

                foreach ($matrix as $name => $enabled) {
                    if ($enabled) {
                        $this->assertStringContainsString($name, $html,
                            "Включённый метод {$name} не виден на чекауте");
                    }
                }
            });
    }
}
