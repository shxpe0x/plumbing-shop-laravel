<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 42: Отзывы — доступ к форме
// Validates: Requirements 12.2

namespace Tests\Feature\Properties\Reviews;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property42AccessTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_guest_redirected_to_login_authenticated_sees_form(): void
    {
        $product = Product::factory()->create();

        $this
            ->forAll(Generator\elements([
                ['guest'],
                ['authenticated'],
            ]))
            ->then(function (array $kind) use ($product): void {
                // Eris iterations share TestCase state — гарантируем guest на старте
                // каждой итерации.
                auth()->guard('web')->logout();

                if ($kind[0] === 'guest') {
                    $resp = $this->get('/reviews/create/product/'.$product->id);
                    // Guest всегда редиректится на форму входа.
                    $this->assertTrue($resp->isRedirect(),
                        'Guest должен получать редирект, а не страницу формы');
                    $this->assertStringContainsString('login', (string) $resp->headers->get('Location'));
                } else {
                    $user = User::factory()->create();
                    $resp = $this->actingAs($user)->get('/reviews/create/product/'.$product->id);
                    $resp->assertStatus(200);
                }
            });
    }
}
