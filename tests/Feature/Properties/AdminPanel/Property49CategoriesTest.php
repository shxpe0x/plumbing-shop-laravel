<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 49: Каталог-админ — категории
// Validates: Requirements 13.7, 13.8

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property49CategoriesTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_unique_name_within_parent_and_delete_blocked_when_products_attached(): void
    {
        $admin = User::factory()->administrator()->create();

        $this
            ->forAll(Generator\choose(1, 9999))
            ->then(function (int $seed) use ($admin): void {
                $parent = Category::factory()->create(['name' => "P{$seed}"]);
                $existing = Category::factory()->create([
                    'parent_id' => $parent->id,
                    'name' => 'Sub'.$seed,
                ]);

                // Уникальность (parent_id, name).
                $resp = $this->actingAs($admin)
                    ->from(route('admin.categories.create'))
                    ->post(route('admin.categories.store'), [
                        'name' => 'Sub'.$seed,
                        'parent_id' => $parent->id,
                    ]);
                $errors = session('errors')?->getBag('default')?->toArray() ?? [];
                $this->assertNotEmpty($errors,
                    "Дубликат (parent, name) для seed={$seed} прошёл");

                // Запрет удаления при наличии товаров.
                $cat = Category::factory()->create();
                Product::factory()->inCategory($cat)->create();
                $resp = $this->actingAs($admin)->delete(route('admin.categories.destroy', $cat->id));
                $msg = session('error') ?? '';
                $this->assertStringContainsString('товаров', (string) $msg,
                    'При наличии товаров не отклонено удаление');
                $this->assertNotNull(Category::query()->find($cat->id), 'Категория удалена несмотря на товары');
            });
    }
}
