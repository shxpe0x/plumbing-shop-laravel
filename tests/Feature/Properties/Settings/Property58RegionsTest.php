<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 58: Настройки — регионы и тарифы
// Validates: Requirements 16.6, 16.7

namespace Tests\Feature\Properties\Settings;

use App\Models\User;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property58RegionsTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_tariff_in_0_to_1_000_000_with_two_decimal_places(): void
    {
        $admin = User::factory()->administrator()->create();

        $this
            ->forAll(
                Generator\elements([
                    '0', '0.00', '500', '500.50', '999999.99', '1000000', '1000000.00',
                    '-1', '1000000.01', '999999.999', 'abc', '500.123',
                ]),
            )
            ->then(function (string $tariff) use ($admin): void {
                $resp = $this->actingAs($admin)->post(
                    route('admin.delivery-regions.store'),
                    ['name' => 'Test', 'tariff' => $tariff],
                );

                // Парсим ожидаемый исход.
                $isValid = is_numeric($tariff)
                    && (float) $tariff >= 0
                    && (float) $tariff <= 1_000_000
                    && preg_match('/^\d+(?:\.\d{1,2})?$/', $tariff) === 1;

                if ($isValid) {
                    $resp->assertRedirect(route('admin.delivery-regions.index'));
                } else {
                    // Должна быть ошибка валидации (HTTP 302 + session errors).
                    $this->assertNotEmpty(
                        session('errors')?->getBag('default')?->toArray() ?? [],
                        "Тариф {$tariff} не отклонён",
                    );
                }
            });
    }
}
