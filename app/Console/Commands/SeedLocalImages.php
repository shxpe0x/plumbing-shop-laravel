<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Catalog\Models\Banner;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Content\Models\BlogPost;
use Cocur\Slugify\Slugify;
use Database\Seeders\Helpers\SeedImageGenerator;
use Illuminate\Console\Command;

/**
 * Скачивает реальные фото сантехники из CDN-источников (Unsplash + Picsum
 * как fallback) в storage/app/public/seed/... и переписывает ссылки в БД
 * на локальные пути. Если сеть недоступна или конкретный URL вернул 404 —
 * рисует читаемую заглушку через SeedImageGenerator.
 *
 * Запуск: php artisan seed:local-images [--force] [--no-download]
 *  --force        Перегенерировать всё, даже если ссылка уже локальная.
 *  --no-download  Не качать из сети, рисовать только плейсхолдеры.
 */
final class SeedLocalImages extends Command
{
    /** {@inheritDoc} */
    protected $signature = 'seed:local-images
        {--force : Перегенерировать всё, даже если ссылка уже локальная}
        {--no-download : Не качать из сети, рисовать только плейсхолдеры}';

    /** {@inheritDoc} */
    protected $description = 'Скачать реальные фото в storage/app/public/seed и переписать ссылки в БД';

    /** Базовая длительность HTTP-запроса. */
    private const HTTP_TIMEOUT = 8;

    /**
     * Кэш скачанных URL → локальный относительный путь, чтобы одно и то же
     * фото не дублировать на диске.
     *
     * @var array<string, string>
     */
    private array $downloadCache = [];

    /**
     * Каталог живых фото-URL по тематике. Берём фото без ?w-параметра, чтобы
     * добавить параметры под нужный размер на лету.
     *
     * @var array<string, list<string>>
     */
    private const STOCK_PHOTOS = [
        'смесители' => [
            'https://images.unsplash.com/photo-1584622781867-bc4b66042f86',
            'https://images.unsplash.com/photo-1620626011761-996317b8d101',
            'https://images.unsplash.com/photo-1565182999561-18d7dc61c393',
            'https://images.unsplash.com/photo-1564540583246-934409427776',
            'https://images.unsplash.com/photo-1542013936693-884638d954c1',
            'https://images.unsplash.com/photo-1584622781867-bc4b66042f86',
        ],
        'раковины' => [
            'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14',
            'https://images.unsplash.com/photo-1584622650111-993a426fbf0a',
            'https://images.unsplash.com/photo-1556909114-44e3e9399a2f',
            'https://images.unsplash.com/photo-1571942676516-f25b1b48e8b1',
        ],
        'унитазы' => [
            'https://images.unsplash.com/photo-1564540583246-934409427776',
            'https://images.unsplash.com/photo-1584622650111-993a426fbf0a',
            'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14',
            'https://images.unsplash.com/photo-1620626011761-996317b8d101',
        ],
        'душевые системы' => [
            'https://images.unsplash.com/photo-1565538810643-b5bdb714032a',
            'https://images.unsplash.com/photo-1584622781867-bc4b66042f86',
            'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14',
            'https://images.unsplash.com/photo-1620626011761-996317b8d101',
        ],
        'ванны' => [
            'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14',
            'https://images.unsplash.com/photo-1584622650111-993a426fbf0a',
            'https://images.unsplash.com/photo-1556910632-1dd9f6c5cd62',
            'https://images.unsplash.com/photo-1620626011761-996317b8d101',
        ],
        'сифоны' => [
            'https://images.unsplash.com/photo-1620626011761-996317b8d101',
            'https://images.unsplash.com/photo-1620626011671-19eda63bbecf',
            'https://images.unsplash.com/photo-1584622781867-bc4b66042f86',
        ],
        'подводки' => [
            'https://images.unsplash.com/photo-1620626011761-996317b8d101',
            'https://images.unsplash.com/photo-1584622781867-bc4b66042f86',
            'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14',
        ],
        'аксессуары' => [
            'https://images.unsplash.com/photo-1556909114-44e3e9399a2f',
            'https://images.unsplash.com/photo-1620626011761-996317b8d101',
            'https://images.unsplash.com/photo-1556910632-1dd9f6c5cd62',
        ],
        'banner' => [
            'https://images.unsplash.com/photo-1620626011761-996317b8d101',
            'https://images.unsplash.com/photo-1564540583246-934409427776',
            'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14',
            'https://images.unsplash.com/photo-1556910632-1dd9f6c5cd62',
        ],
        'blog' => [
            'https://images.unsplash.com/photo-1556909114-44e3e9399a2f',
            'https://images.unsplash.com/photo-1556910632-1dd9f6c5cd62',
            'https://images.unsplash.com/photo-1565538810643-b5bdb714032a',
            'https://images.unsplash.com/photo-1620626011761-996317b8d101',
            'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14',
        ],
    ];

    public function handle(SeedImageGenerator $gen): int
    {
        $force = (bool) $this->option('force');
        $allowDownload = ! (bool) $this->option('no-download');

        $base = \storage_path('app'.\DIRECTORY_SEPARATOR.'public'.\DIRECTORY_SEPARATOR.'seed');
        $dirs = [
            'products'   => $base.\DIRECTORY_SEPARATOR.'products',
            'banners'    => $base.\DIRECTORY_SEPARATOR.'banners',
            'blog'       => $base.\DIRECTORY_SEPARATOR.'blog',
            'categories' => $base.\DIRECTORY_SEPARATOR.'categories',
        ];
        foreach ($dirs as $dir) {
            if (! \is_dir($dir)) {
                \mkdir($dir, 0o775, true);
            }
        }
        $this->ensureStorageLink();

        $this->processProducts($gen, $dirs['products'], $force, $allowDownload);
        $this->processBanners($gen, $dirs['banners'], $force, $allowDownload);
        $this->processBlog($gen, $dirs['blog'], $force, $allowDownload);
        $this->processCategories($gen, $dirs['categories'], $force, $allowDownload);

        $this->info('Готово. Картинки в storage/app/public/seed, доступны через /storage/seed/...');

        return self::SUCCESS;
    }

    private function ensureStorageLink(): void
    {
        $public = \public_path('storage');
        if (\file_exists($public) || \is_link($public)) {
            return;
        }
        $this->call('storage:link');
    }

    private function processProducts(SeedImageGenerator $gen, string $dir, bool $force, bool $allowDownload): void
    {
        $count = ProductImage::query()->count();
        if ($count === 0) {
            $this->warn('Нет product_images — создавать нечего.');

            return;
        }

        $this->info("Товары: {$count} фото.");
        $bar = $this->output->createProgressBar($count);
        $bar->start();
        $downloaded = 0;
        $placeholders = 0;

        ProductImage::query()
            ->with(['product:id,name,category_id'])
            ->orderBy('id')
            ->chunkById(100, function ($chunk) use ($gen, $dir, $force, $allowDownload, $bar, &$downloaded, &$placeholders): void {
                foreach ($chunk as $img) {
                    /** @var ProductImage $img */
                    if (! $force && ! $this->isExternal((string) ($img->path ?? ''))) {
                        $bar->advance();

                        continue;
                    }

                    $product = $img->product;
                    $catKey = $this->categoryKeyFor($product?->category_id);
                    $position = (int) $img->position;
                    $seed = ($img->id * 31) + $position * 7;
                    $filename = \sprintf('p%d-%d.jpg', (int) $img->product_id, $position);
                    $abs = $dir.\DIRECTORY_SEPARATOR.$filename;

                    $ok = false;
                    if ($allowDownload) {
                        $ok = $this->tryDownloadFromPool(
                            $abs,
                            $catKey,
                            $seed,
                            800,
                            800,
                        );
                        if ($ok) {
                            $downloaded++;
                        }
                    }
                    if (! $ok) {
                        $gen->generateProduct($abs, $catKey, (string) ($product?->name ?? ''), $seed);
                        $placeholders++;
                    }

                    $img->update([
                        'path'         => 'seed/products/'.$filename,
                        'external_url' => null,
                        'mime'         => 'image/jpeg',
                        'width'        => 800,
                        'height'       => 800,
                        'bytes'        => @\filesize($abs) ?: 200_000,
                    ]);
                    $bar->advance();
                }
            }, 'id');

        $bar->finish();
        $this->newLine();
        $this->line("  скачано: {$downloaded}, плейсхолдеров: {$placeholders}");
    }

    private function processBanners(SeedImageGenerator $gen, string $dir, bool $force, bool $allowDownload): void
    {
        $count = Banner::query()->count();
        if ($count === 0) {
            return;
        }

        $this->info("Баннеры: {$count}.");
        $downloaded = 0;
        $placeholders = 0;
        foreach (Banner::query()->orderBy('id')->get() as $banner) {
            /** @var Banner $banner */
            if (! $force && ! $this->isExternal((string) ($banner->image_path ?? ''))) {
                continue;
            }

            $filename = \sprintf('b%d.jpg', $banner->id);
            $abs = $dir.\DIRECTORY_SEPARATOR.$filename;
            $seed = (int) $banner->id * 13;

            $ok = $allowDownload && $this->tryDownloadFromPool($abs, 'banner', $seed, 1600, 600);
            if ($ok) {
                $downloaded++;
            } else {
                $gen->generateBanner($abs, (string) $banner->title, $seed);
                $placeholders++;
            }

            $banner->update(['image_path' => 'seed/banners/'.$filename]);
        }
        $this->line("  скачано: {$downloaded}, плейсхолдеров: {$placeholders}");
    }

    private function processBlog(SeedImageGenerator $gen, string $dir, bool $force, bool $allowDownload): void
    {
        $count = BlogPost::query()->count();
        if ($count === 0) {
            return;
        }

        $this->info("Блог: {$count} постов.");
        $downloaded = 0;
        $placeholders = 0;
        foreach (BlogPost::query()->orderBy('id')->get() as $post) {
            /** @var BlogPost $post */
            if (! $force && ! $this->isExternal((string) ($post->cover_image_url ?? ''))) {
                continue;
            }

            $filename = \sprintf('blog%d.jpg', $post->id);
            $abs = $dir.\DIRECTORY_SEPARATOR.$filename;
            $seed = (int) $post->id * 17;

            $ok = $allowDownload && $this->tryDownloadFromPool($abs, 'blog', $seed, 1280, 720);
            if ($ok) {
                $downloaded++;
            } else {
                $gen->generateBlog($abs, (string) $post->title, $seed);
                $placeholders++;
            }

            $post->update(['cover_image_url' => '/storage/seed/blog/'.$filename]);
        }
        $this->line("  скачано: {$downloaded}, плейсхолдеров: {$placeholders}");
    }

    private function processCategories(SeedImageGenerator $gen, string $dir, bool $force, bool $allowDownload): void
    {
        $cats = Category::query()->whereNull('parent_id')->orderBy('position')->get();
        if ($cats->isEmpty()) {
            return;
        }

        $this->info('Категории: '.$cats->count().'.');
        $slugify = new Slugify();
        $slugify->activateRuleSet('russian');

        $downloaded = 0;
        $placeholders = 0;
        foreach ($cats as $cat) {
            if (! $force && ! $this->isExternal((string) ($cat->image_url ?? ''))) {
                continue;
            }

            $key = \mb_strtolower($cat->name);
            $filename = $slugify->slugify($cat->name).'.jpg';
            $abs = $dir.\DIRECTORY_SEPARATOR.$filename;
            $seed = (int) $cat->id * 23;

            $ok = $allowDownload && $this->tryDownloadFromPool($abs, $key, $seed, 1024, 768);
            if ($ok) {
                $downloaded++;
            } else {
                $gen->generateCategory($abs, $key, (string) $cat->name, $seed);
                $placeholders++;
            }

            $cat->update(['image_url' => '/storage/seed/categories/'.$filename]);
        }
        $this->line("  скачано: {$downloaded}, плейсхолдеров: {$placeholders}");
    }

    /**
     * Пробует скачать одно из фото каталога STOCK_PHOTOS под нужный размер.
     * Если все варианты упали — пробуем picsum.photos с детерминированным seed.
     */
    private function tryDownloadFromPool(string $absPath, string $catKey, int $seed, int $w, int $h): bool
    {
        $candidates = $this->candidatesFor($catKey);
        $count = \count($candidates);
        if ($count === 0) {
            return $this->tryDownloadPicsum($absPath, $seed, $w, $h);
        }

        for ($i = 0; $i < $count; $i++) {
            $base = $candidates[($seed + $i) % $count];
            $url = $base.'?w='.$w.'&h='.$h.'&fit=crop&auto=format';
            if ($this->downloadTo($url, $absPath)) {
                return true;
            }
        }

        return $this->tryDownloadPicsum($absPath, $seed, $w, $h);
    }

    private function tryDownloadPicsum(string $absPath, int $seed, int $w, int $h): bool
    {
        $url = \sprintf('https://picsum.photos/seed/plumbing-%d/%d/%d', $seed, $w, $h);

        return $this->downloadTo($url, $absPath);
    }

    /**
     * @return list<string>
     */
    private function candidatesFor(string $catKey): array
    {
        $key = \mb_strtolower($catKey);
        if (isset(self::STOCK_PHOTOS[$key])) {
            return self::STOCK_PHOTOS[$key];
        }
        // Алиасы и частичные совпадения.
        foreach (self::STOCK_PHOTOS as $stockKey => $list) {
            if (\str_contains($key, $stockKey) || \str_contains($stockKey, $key)) {
                return $list;
            }
        }

        return self::STOCK_PHOTOS['аксессуары'];
    }

    /**
     * Скачивает URL в файл; возвращает true только если получен валидный
     * image-ответ (минимум 4 КБ и Content-Type начинается с image/).
     */
    private function downloadTo(string $url, string $absPath): bool
    {
        if (isset($this->downloadCache[$url]) && \is_file($this->downloadCache[$url])) {
            return @\copy($this->downloadCache[$url], $absPath) === true;
        }

        if (! \function_exists('curl_init')) {
            return false;
        }

        $fp = @\fopen($absPath, 'wb');
        if ($fp === false) {
            return false;
        }

        $ch = \curl_init($url);
        \curl_setopt_array($ch, [
            \CURLOPT_FILE           => $fp,
            \CURLOPT_FOLLOWLOCATION => true,
            \CURLOPT_MAXREDIRS      => 4,
            \CURLOPT_TIMEOUT        => self::HTTP_TIMEOUT,
            \CURLOPT_CONNECTTIMEOUT => 4,
            \CURLOPT_USERAGENT      => 'plumbing-shop-seeder/1.0',
            \CURLOPT_FAILONERROR    => true,
            \CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $ok = \curl_exec($ch);
        $code = (int) \curl_getinfo($ch, \CURLINFO_RESPONSE_CODE);
        $type = (string) \curl_getinfo($ch, \CURLINFO_CONTENT_TYPE);
        \curl_close($ch);
        \fclose($fp);

        if ($ok === false || $code < 200 || $code >= 300) {
            @\unlink($absPath);

            return false;
        }
        if (! \str_starts_with($type, 'image/')) {
            @\unlink($absPath);

            return false;
        }
        if ((int) @\filesize($absPath) < 4096) {
            @\unlink($absPath);

            return false;
        }

        $this->downloadCache[$url] = $absPath;

        return true;
    }

    private function categoryKeyFor(?int $categoryId): string
    {
        if ($categoryId === null) {
            return 'аксессуары';
        }

        $name = (string) Category::query()
            ->whereKey($categoryId)
            ->value('name');

        return \mb_strtolower($name) ?: 'аксессуары';
    }

    private function isExternal(string $value): bool
    {
        if ($value === '') {
            return true;
        }

        return \str_starts_with($value, 'http://') || \str_starts_with($value, 'https://');
    }
}
