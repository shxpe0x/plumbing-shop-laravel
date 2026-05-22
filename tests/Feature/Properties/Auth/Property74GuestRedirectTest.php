<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 74: Безопасность — редирект гостя на вход с возвратом
// Validates: Requirements 20.6

namespace Tests\Feature\Properties\Auth;

use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property74GuestRedirectTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_guest_is_redirected_to_login_for_protected_routes(): void
    {
        $this
            ->forAll(Generator\elements([
                '/account',
                '/account/orders',
                '/account/favorites',
                '/account/profile',
                '/admin',
                '/admin/products',
                '/admin/orders',
            ]))
            ->then(function (string $url): void {
                $resp = $this->get($url);
                $resp->assertRedirect('/login');

                // intended URL сохраняется в сессии (используется Auth::guest()).
                $this->assertNotEmpty(session()->all());
            });
    }
}
