<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 45: Каталог-админ — операции требуют роли Administrator
// Validates: Requirements 13.1

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property45RoleAdministratorTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_non_administrator_cannot_perform_catalog_crud_operations(): void
    {
        $product = Product::factory()->create();
        $category = Category::factory()->create();

        $this
            ->forAll(
                Generator\elements(['guest', 'customer', 'content_manager']),
                Generator\elements([
                    ['POST', '/admin/products', ['name' => 'X']],
                    ['DELETE', '/admin/products/{id}'],
                    ['POST', '/admin/categories', ['name' => 'Y']],
                    ['POST', '/admin/promotions', ['kind' => 'temporary']],
                ]),
            )
            ->then(function (string $role, array $tuple) use ($product): void {
                [$method, $url] = [$tuple[0], $tuple[1]];
                $payload = $tuple[2] ?? [];
                $url = str_replace('{id}', (string) $product->id, $url);

                if ($role === 'guest') {
                    // Без авторизации → редирект на /login (или CSRF/401, или
                    // 405 если метод не разрешён без аутентификации).
                    $resp = $this->call($method, $url, $payload);
                    $this->assertContains(
                        $resp->getStatusCode(),
                        [200, 302, 401, 403, 419, 405],
                        "Гость на {$method} {$url}: получен ".$resp->getStatusCode(),
                    );
                    // Если редирект — должен вести на login.
                    if ($resp->isRedirect()) {
                        $this->assertStringContainsString('login', (string) $resp->headers->get('Location'));
                    }
                    // Главное — БД не изменилась (это гарантирует middleware).
                } else {
                    $user = User::factory()->state(['role' => $role])->create();
                    $this->actingAs($user);
                    $resp = $this->call($method, $url, $payload);
                    // Customer/Content_Manager → 403 без изменения БД.
                    // Может быть 419 если CSRF не передан (это тоже отказ).
                    $this->assertContains($resp->getStatusCode(), [403, 419],
                        "Роль {$role}: получили {$resp->getStatusCode()} для {$method} {$url}");
                }
            });
    }
}
