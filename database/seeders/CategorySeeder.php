<?php

namespace Database\Seeders;

use Cocur\Slugify\Slugify;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the 8 top-level categories and the 3 subcategories of «Смесители».
 *
 * Idempotent: re-running this seeder will not violate the unique
 * constraints on `categories.slug` and `(parent_id, name)`.
 *
 * Validates: Requirements 3.1, 3.2.
 */
class CategorySeeder extends Seeder
{
    /**
     * Top-level categories in canonical display order (Requirement 3.1).
     *
     * @var list<string>
     */
    private const TOP_LEVEL = [
        'Смесители',
        'Раковины',
        'Унитазы',
        'Душевые системы',
        'Ванны',
        'Сифоны',
        'Подводки',
        'Аксессуары',
    ];

    /**
     * Subcategories of «Смесители» in canonical order (Requirement 3.2).
     *
     * @var list<string>
     */
    private const FAUCET_SUBCATEGORIES = [
        'Для кухни',
        'Для ванны',
        'Для душа',
    ];

    public function run(): void
    {
        $slugify = new Slugify();
        $slugify->activateRuleSet('russian');

        $now = Carbon::now();

        // 1. Insert / update the 8 top-level categories with positions 1..8.
        $faucetsId = null;
        foreach (self::TOP_LEVEL as $index => $name) {
            $slug = $slugify->slugify($name);
            $position = $index + 1;

            DB::table('categories')->updateOrInsert(
                ['slug' => $slug],
                [
                    'parent_id' => null,
                    'name' => $name,
                    'position' => $position,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );

            if ($name === 'Смесители') {
                $faucetsId = (int) DB::table('categories')
                    ->where('slug', $slug)
                    ->value('id');
            }
        }

        if ($faucetsId === null) {
            // Defensive: should never happen because the loop above always inserts «Смесители».
            return;
        }

        // 2. Insert / update the 3 subcategories under «Смесители» with positions 1..3.
        foreach (self::FAUCET_SUBCATEGORIES as $index => $name) {
            $slug = $slugify->slugify($name);
            $position = $index + 1;

            DB::table('categories')->updateOrInsert(
                ['slug' => $slug],
                [
                    'parent_id' => $faucetsId,
                    'name' => $name,
                    'position' => $position,
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }

        // 3. Заполняем image_url для 8 верхних категорий — Unsplash CDN, без ключа.
        $categoryImages = [
            'Смесители'        => 'https://images.unsplash.com/photo-1584622781867-bc4b66042f86?w=800',
            'Раковины'         => 'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14?w=800',
            'Унитазы'          => 'https://images.unsplash.com/photo-1564540583246-934409427776?w=800',
            'Душевые системы'  => 'https://images.unsplash.com/photo-1565538810643-b5bdb714032a?w=800',
            'Ванны'            => 'https://images.unsplash.com/photo-1556910632-1dd9f6c5cd62?w=800',
            'Сифоны'           => 'https://images.unsplash.com/photo-1620626011671-19eda63bbecf?w=800',
            'Подводки'         => 'https://images.unsplash.com/photo-1620626011761-996317b8d101?w=800',
            'Аксессуары'       => 'https://images.unsplash.com/photo-1556909114-44e3e9399a2f?w=800',
        ];

        foreach ($categoryImages as $name => $url) {
            DB::table('categories')
                ->whereNull('parent_id')
                ->where('name', $name)
                ->update([
                    'image_url'  => $url,
                    'updated_at' => $now,
                ]);
        }
    }
}
