<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property: Seed категорий — 8 верхних + 3 у «Смесителей»
// Validates: Requirements 3.1, 3.2 (task 1.4)

namespace Tests\Unit\Catalog;

use App\Modules\Catalog\Models\Category;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property01CategorySeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_creates_8_top_level_and_3_subcategories_under_faucets(): void
    {
        (new CategorySeeder())->run();

        $topLevel = Category::query()->whereNull('parent_id')->get();
        $this->assertCount(8, $topLevel);

        $expectedTop = [
            'Смесители', 'Раковины', 'Унитазы', 'Душевые системы',
            'Ванны', 'Сифоны', 'Подводки', 'Аксессуары',
        ];
        foreach ($expectedTop as $name) {
            $this->assertTrue(
                $topLevel->where('name', $name)->isNotEmpty(),
                "Не найдена верхняя категория «{$name}»",
            );
        }

        $faucets = Category::query()->where('name', 'Смесители')->whereNull('parent_id')->firstOrFail();
        $subs = Category::query()->where('parent_id', $faucets->id)->get();
        $this->assertCount(3, $subs);

        foreach (['Для кухни', 'Для ванны', 'Для душа'] as $sub) {
            $this->assertTrue($subs->where('name', $sub)->isNotEmpty(), "Не найдена подкатегория «{$sub}»");
        }
    }
}
