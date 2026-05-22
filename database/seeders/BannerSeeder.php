<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Models\Banner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * BannerSeeder — 4 баннера на главной страницы.
 *
 * Идемпотентность: используется updateOrCreate по полю `title`.
 * Изображения — внешние URL Unsplash CDN (заданы в коде сидера),
 * чтобы избежать необходимости копирования файлов в storage.
 */
final class BannerSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $items = [
            [
                'title'    => 'Скидка 30% на смесители Grohe',
                'subtitle' => 'Германское качество в каждой капле — успейте выбрать со скидкой до конца месяца.',
                'link_url' => '/catalog/smesiteli',
                'image'    => 'https://images.unsplash.com/photo-1620626011761-996317b8d101?w=1200',
                'position' => 0,
            ],
            [
                'title'    => 'Новая коллекция душевых систем Hansgrohe',
                'subtitle' => 'Тропические лейки и встроенные термостаты — комфортный душ каждый день.',
                'link_url' => '/catalog/dushevye-sistemy',
                'image'    => 'https://images.unsplash.com/photo-1564540583246-934409427776?w=1200',
                'position' => 1,
            ],
            [
                'title'    => 'Бесплатная доставка от 10 000 ₽',
                'subtitle' => 'По всей России. Подъём на этаж — бесплатно при заказе от 30 000 ₽.',
                'link_url' => '/delivery',
                'image'    => 'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14?w=1200',
                'position' => 2,
            ],
            [
                'title'    => 'Кэшбек 5% при оплате картой',
                'subtitle' => 'Возвращаем 5% на следующую покупку — программа «Plumbing Club».',
                'link_url' => '/about',
                'image'    => 'https://images.unsplash.com/photo-1556910632-1dd9f6c5cd62?w=1200',
                'position' => 3,
            ],
        ];

        foreach ($items as $item) {
            Banner::query()->updateOrCreate(
                ['title' => $item['title']],
                [
                    'subtitle'     => $item['subtitle'],
                    'image_path'   => $item['image'],
                    'link_url'     => $item['link_url'],
                    'position'     => $item['position'],
                    'is_published' => true,
                    'published_at' => $now,
                ],
            );
        }
    }
}
