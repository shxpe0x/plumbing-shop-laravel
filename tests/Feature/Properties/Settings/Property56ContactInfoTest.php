<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 56: Настройки — приём контактной информации
// Validates: Requirements 16.1, 16.2, 16.3

namespace Tests\Feature\Properties\Settings;

use App\Models\User;
use App\Modules\AdminPanel\Models\Setting;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property56ContactInfoTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_contact_info_within_bounds_is_saved_invalid_rejected(): void
    {
        $admin = User::factory()->administrator()->create();

        $this
            ->forAll(
                // 0..7 (вокруг границы 1..5);
                Generator\choose(0, 7),
                // 0..6 (вокруг границы 1..3);
                Generator\choose(0, 6),
                // 0..700 (вокруг 5..500);
                Generator\choose(0, 700),
            )
            ->then(function (int $phonesCount, int $emailsCount, int $addressLen) use ($admin): void {
                $beforeSettings = Setting::current()->toArray();

                $payload = [
                    'contact_phones' => $phonesCount === 0 ? [] : array_fill(0, $phonesCount, '+71234567890'),
                    'contact_emails' => $emailsCount === 0 ? [] : array_fill(0, $emailsCount, 'a@b.example'),
                    'address'        => $addressLen === 0 ? '' : str_repeat('a', $addressLen),
                ];

                $isValid = $phonesCount >= 1 && $phonesCount <= 5
                    && $emailsCount >= 1 && $emailsCount <= 3
                    && $addressLen >= 5 && $addressLen <= 500;

                // Чистим session-errors с прошлой итерации.
                session()->forget('errors');

                $resp = $this->actingAs($admin)
                    ->from(route('admin.settings.show'))
                    ->put(route('admin.settings.update'), $payload);

                if ($isValid) {
                    $resp->assertRedirect();
                    $resp->assertSessionHasNoErrors();
                    $fresh = Setting::current()->fresh();
                    $this->assertCount($phonesCount, $fresh->contact_phones ?? []);
                    $this->assertCount($emailsCount, $fresh->contact_emails ?? []);
                } else {
                    // Должна быть ошибка в session, либо HTTP 422.
                    $errors = session('errors')?->getBag('default')?->toArray() ?? [];
                    $this->assertNotEmpty($errors,
                        "Невалидные данные приняты ({$phonesCount} phones, {$emailsCount} emails, {$addressLen} addr)");

                    // Старые значения не изменились (Req 16.3).
                    $after = Setting::current()->fresh()->toArray();
                    $this->assertSame(
                        $beforeSettings['contact_phones'] ?? null,
                        $after['contact_phones'] ?? null,
                    );
                }
            });
    }
}
