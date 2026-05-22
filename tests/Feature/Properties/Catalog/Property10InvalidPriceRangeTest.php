<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 10: Каталог — отказ при невалидном диапазоне цены
// Validates: Requirements 3.8

namespace Tests\Feature\Properties\Catalog;

use App\Modules\Catalog\Services\FilterSet;
use Eris\Generator;
use Eris\TestTrait;
use InvalidArgumentException;
use Tests\TestCase;

final class Property10InvalidPriceRangeTest extends TestCase
{
    use TestTrait;

    public function test_pmin_greater_than_pmax_is_rejected(): void
    {
        $this
            ->forAll(
                Generator\choose(1000, 9_000_000),
                Generator\choose(0, 999),
            )
            ->then(function (int $pmin, int $pmax): void {
                $this->assertGreaterThan($pmax, $pmin);

                try {
                    new FilterSet(priceMin: $pmin, priceMax: $pmax);
                    $this->fail('Ожидалось InvalidArgumentException на pmin > pmax.');
                } catch (InvalidArgumentException $e) {
                    $this->assertStringContainsString('Минимальная', $e->getMessage());
                }
            });
    }

    public function test_non_numeric_price_is_rejected_via_request_parser(): void
    {
        $this
            ->forAll(Generator\elements(['abc', '1.5', 'foo', '-99', '!!!']))
            ->then(function (string $bad): void {
                try {
                    FilterSet::fromRequest(['pmin' => $bad]);
                    $this->fail('Ожидался отказ для значения '.var_export($bad, true));
                } catch (InvalidArgumentException $e) {
                    $this->assertStringContainsString('целым', $e->getMessage());
                }
            });
    }
}
