<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 50: Каталог-админ — границы акций
// Validates: Requirements 13.9, 13.10

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use App\Modules\Catalog\Models\Promotion;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property50PromotionsTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_promotion_validation_xor_and_dates(): void
    {
        $admin = User::factory()->administrator()->create();

        $this
            ->forAll(
                Generator\elements(['ends_before_starts', 'percent_only', 'fixed_only', 'both', 'neither', 'percent_outside']),
            )
            ->then(function (string $kind) use ($admin): void {
                $base = [
                    'kind' => 'temporary',
                    'starts_at' => now()->subDay()->toIso8601String(),
                    'ends_at'   => now()->addDay()->toIso8601String(),
                    'is_published' => '1',
                ];

                $payload = $base;
                switch ($kind) {
                    case 'ends_before_starts':
                        $payload['ends_at'] = now()->subDays(2)->toIso8601String();
                        $payload['discount_percent'] = 10;
                        break;
                    case 'percent_only':
                        $payload['discount_percent'] = 50;
                        break;
                    case 'fixed_only':
                        $payload['discount_fixed'] = '100.00';
                        break;
                    case 'both':
                        $payload['discount_percent'] = 50;
                        $payload['discount_fixed'] = '100.00';
                        break;
                    case 'neither':
                        // ни процент, ни сумма
                        break;
                    case 'percent_outside':
                        $payload['discount_percent'] = 100; // вне 1..99
                        break;
                }

                $resp = $this->actingAs($admin)
                    ->from(route('admin.promotions.create'))
                    ->post(route('admin.promotions.store'), $payload);

                $errors = session('errors')?->getBag('default')?->toArray() ?? [];

                $shouldPass = in_array($kind, ['percent_only', 'fixed_only'], true);

                if ($shouldPass) {
                    $this->assertEmpty($errors, "Валидная акция ({$kind}) отклонена: ".json_encode($errors));
                    $this->assertGreaterThan(0, Promotion::query()->count());
                } else {
                    $this->assertNotEmpty($errors, "Невалидная акция ({$kind}) принята");
                }
            });
    }
}
