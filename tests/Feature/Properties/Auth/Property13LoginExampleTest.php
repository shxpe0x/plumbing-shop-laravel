<?php

declare(strict_types=1);

// Feature: plumbing-shop, Unit-тест формы входа (task 2.13)
// Validates: Requirements 7.6, 7.7

namespace Tests\Feature\Properties\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class Property13LoginExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_login_redirects_to_account_dashboard(): void
    {
        User::factory()->create([
            'email'    => 'user@example.com',
            'password' => Hash::make('Pa55word!'),
            'status'   => User::STATUS_ACTIVE,
        ]);

        $resp = $this->post('/login', [
            'email'    => 'user@example.com',
            'password' => 'Pa55word!',
        ]);
        $resp->assertRedirect('/account');
        $this->assertAuthenticated();
    }

    public function test_failed_login_shows_unified_error_without_revealing_field(): void
    {
        User::factory()->create([
            'email'    => 'user@example.com',
            'password' => Hash::make('Pa55word!'),
            'status'   => User::STATUS_ACTIVE,
        ]);

        $resp = $this->post('/login', [
            'email'    => 'user@example.com',
            'password' => 'WRONG!',
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHasErrors(['email']);

        $errors = session('errors')->getBag('default')->toArray();
        $msg = (string) ($errors['email'][0] ?? '');
        $this->assertSame('Неверный email или пароль.', $msg);
    }
}
