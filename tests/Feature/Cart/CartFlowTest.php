<?php

declare(strict_types=1);

namespace Tests\Feature\Cart;

use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Покрывает задачу 5.2 — страница корзины и AJAX-эндпоинты.
 *
 * Validates: Requirements 5.1, 5.2, 5.4, 5.5, 5.6.
 */
final class CartFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $stock = 10, string $price = '199.99', string $name = 'Смеситель Кухонный'): Product
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'cat-flow-'.uniqid()],
            ['name' => 'Flow category', 'parent_id' => null, 'position' => 0],
        );

        $sku = 'SKU-'.uniqid();

        return Product::create([
            'sku'          => $sku,
            'name'         => $name,
            'brand'        => 'TestBrand',
            'slug'         => 'p-'.$sku,
            'description'  => 'desc',
            'price'        => $price,
            'stock'        => $stock,
            'category_id'  => $category->id,
            'availability' => 'in_stock',
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    public function test_get_cart_with_empty_cart_shows_empty_message_and_catalog_link(): void
    {
        $response = $this->get('/cart');

        $response->assertStatus(200);
        $response->assertSee('Корзина пуста');
        // Кнопка перехода в каталог (Requirement 5.5).
        $response->assertSee('href="/catalog"', false);
    }

    public function test_get_cart_with_items_shows_item_names_and_total(): void
    {
        $product = $this->makeProduct(stock: 5, price: '100.00', name: 'Раковина Стандарт');

        // Добавляем товар через сервис (тот же singleton, что и контроллер).
        app(CartService::class)->add($product->id, 2);

        $response = $this->get('/cart');

        $response->assertStatus(200);
        $response->assertSee('Раковина Стандарт');
        // Итого = 2 × 100.00 = 200.00 ₽; формат с разделителем-запятой.
        $response->assertSee('200,00 ₽', false);
    }

    public function test_add_with_qty_over_stock_returns_notice_about_remainder(): void
    {
        $product = $this->makeProduct(stock: 3, price: '50.00', name: 'Унитаз Эконом');

        $response = $this->postJson('/cart/items', [
            'product_id' => $product->id,
            'qty'        => 99,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('ok', true);

        $payload = $response->json();
        $this->assertIsArray($payload);
        $this->assertArrayHasKey('notice', $payload);
        $this->assertIsString($payload['notice']);
        $this->assertStringContainsString('ограничено остатком', $payload['notice']);
        $this->assertStringContainsString('Унитаз Эконом', $payload['notice']);
    }
}
