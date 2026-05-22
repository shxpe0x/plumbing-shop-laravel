<?php

declare(strict_types=1);

namespace App\Modules\SEO\Services;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Content\Models\BlogPost;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * SitemapService — генерация sitemap.xml для Storefront.
 *
 * Включает все публичные товары, категории и статьи блога.
 * При превышении 50 000 URL или 50 МБ raw XML — выдача разбивается
 * на несколько `sitemap-{N}.xml` с индексным файлом `sitemap.xml`
 * (Requirement 21.5). Расписание — раз в 24 часа (Requirement 21.4).
 *
 * Артефакты пишутся под disk `local` в директорию `sitemap/`,
 * т.е. в `storage/app/sitemap/`. Метод {@see generate()} идемпотентен:
 * директория полностью пересоздаётся при каждом вызове.
 *
 * Validates: Requirements 21.4, 21.5.
 */
class SitemapService
{
    /** Лимит из Requirement 21.5: при превышении начинается разбиение. */
    public const DEFAULT_MAX_URLS_PER_FILE = 50000;

    /** 50 МБ в байтах (Requirement 21.5). */
    public const DEFAULT_MAX_BYTES_PER_FILE = 52_428_800;

    /** Поддиректория на диске `local`, в которую пишется sitemap. */
    public const STORAGE_DIRECTORY = 'sitemap';

    /** Имя индексного / одиночного файла, к которому ведёт `/sitemap.xml`. */
    public const INDEX_FILE = 'sitemap.xml';

    /** Префикс имени для разбитых файлов. */
    public const CHUNK_FILE_PREFIX = 'sitemap-';

    public const CHANGEFREQ_DAILY = 'daily';
    public const CHANGEFREQ_WEEKLY = 'weekly';

    private int $maxUrlsPerFile = self::DEFAULT_MAX_URLS_PER_FILE;

    private int $maxBytesPerFile = self::DEFAULT_MAX_BYTES_PER_FILE;

    /**
     * Тестовый/служебный сеттер: позволяет принудительно понизить лимит,
     * чтобы проверять разбиение на индекс без необходимости создавать
     * 50 001 запись (Requirement 21.5).
     */
    public function setMaxUrlsPerFile(int $maxUrls): void
    {
        if ($maxUrls < 1) {
            throw new InvalidArgumentException('maxUrlsPerFile must be >= 1');
        }
        $this->maxUrlsPerFile = $maxUrls;
    }

    /**
     * Тестовый/служебный сеттер: понижает лимит размера файла,
     * чтобы проверять ветку «разбиение по объёму» (Requirement 21.5).
     */
    public function setMaxBytesPerFile(int $maxBytes): void
    {
        if ($maxBytes < 1024) {
            throw new InvalidArgumentException('maxBytesPerFile must be >= 1024');
        }
        $this->maxBytesPerFile = $maxBytes;
    }

    /**
     * Полная регенерация sitemap. Возвращает абсолютный путь к
     * результирующему файлу — индексному (если было разбиение) или
     * одиночному `sitemap.xml`.
     */
    public function generate(): string
    {
        $disk = Storage::disk('local');
        // Идемпотентность: чистим директорию полностью, чтобы старые
        // sitemap-N.xml не оставались висящими после смены счётчиков.
        $disk->deleteDirectory(self::STORAGE_DIRECTORY);
        $disk->makeDirectory(self::STORAGE_DIRECTORY);

        $urls = $this->collectUrls();
        $chunks = $this->chunkUrls($urls);

        $indexRelative = self::STORAGE_DIRECTORY.'/'.self::INDEX_FILE;

        if (count($chunks) <= 1) {
            // Один файл (включая случай пустого набора URL).
            $disk->put($indexRelative, $this->renderUrlset($chunks[0] ?? []));

            return $disk->path($indexRelative);
        }

        $today = Carbon::now()->format('Y-m-d');
        $childFiles = [];
        foreach ($chunks as $i => $chunk) {
            $name = self::CHUNK_FILE_PREFIX.($i + 1).'.xml';
            $disk->put(self::STORAGE_DIRECTORY.'/'.$name, $this->renderUrlset($chunk));
            $childFiles[] = $name;
        }

        $disk->put($indexRelative, $this->renderSitemapIndex($childFiles, $today));

        return $disk->path($indexRelative);
    }

    /**
     * Собирает все публичные URL Storefront: категории, товары, статьи.
     *
     * @return list<array{loc: string, lastmod: string, changefreq: string}>
     */
    protected function collectUrls(): array
    {
        $urls = [];

        // Категории — публикуются все (Requirement 3.1, 21.4).
        foreach (Category::query()->orderBy('id')->cursor() as $category) {
            /** @var Category $category */
            $urls[] = [
                'loc'        => $this->buildUrl('/catalog/'.$category->slug),
                'lastmod'    => $this->lastmod($category->updated_at ?? $category->created_at),
                'changefreq' => self::CHANGEFREQ_WEEKLY,
            ];
        }

        // Только опубликованные товары (Requirement 21.4).
        foreach (
            Product::query()
                ->where('is_published', true)
                ->orderBy('id')
                ->cursor() as $product
        ) {
            /** @var Product $product */
            $urls[] = [
                'loc'        => $this->buildUrl('/product/'.$product->slug),
                'lastmod'    => $this->lastmod(
                    $product->updated_at ?? $product->published_at ?? $product->created_at
                ),
                'changefreq' => self::CHANGEFREQ_DAILY,
            ];
        }

        // Только опубликованные статьи блога с published_at <= now
        // (Requirement 11.7, 21.4).
        foreach (
            BlogPost::query()
                ->where('is_published', true)
                ->where('published_at', '<=', Carbon::now())
                ->orderBy('id')
                ->cursor() as $post
        ) {
            /** @var BlogPost $post */
            $urls[] = [
                'loc'        => $this->buildUrl('/blog/'.$post->slug),
                'lastmod'    => $this->lastmod(
                    $post->updated_at ?? $post->published_at ?? $post->created_at
                ),
                'changefreq' => self::CHANGEFREQ_WEEKLY,
            ];
        }

        return $urls;
    }

    /**
     * Строит абсолютный URL вида `https://{host}/{path}`. APP_URL приводится
     * к голому хосту (схема отбрасывается), чтобы спецификация
     * `https://{APP_URL}/{path}` выполнялась независимо от формата .env.
     */
    private function buildUrl(string $path): string
    {
        $appUrl = (string) config('app.url', 'http://localhost');
        $host = preg_replace('#^https?://#i', '', $appUrl) ?? $appUrl;
        $host = rtrim((string) $host, '/');

        return 'https://'.$host.'/'.ltrim($path, '/');
    }

    private function lastmod(?CarbonInterface $when): string
    {
        return ($when ?? Carbon::now())->format('Y-m-d');
    }

    /**
     * Разбивает URL на чанки с учётом одновременно лимита по числу URL
     * и лимита по размеру XML (Requirement 21.5). Базовый размер чанка
     * учитывает заголовок и закрывающий тег `<urlset>`.
     *
     * @param  list<array{loc:string,lastmod:string,changefreq:string}>  $urls
     * @return list<list<array{loc:string,lastmod:string,changefreq:string}>>
     */
    private function chunkUrls(array $urls): array
    {
        if ($urls === []) {
            return [];
        }

        $baseSize = strlen($this->urlsetHeader()) + strlen($this->urlsetFooter());
        $chunks = [];
        $current = [];
        $currentSize = $baseSize;

        foreach ($urls as $url) {
            $entrySize = strlen($this->renderUrlEntry($url));
            $exceedsCount = count($current) >= $this->maxUrlsPerFile;
            $exceedsBytes = ($currentSize + $entrySize) > $this->maxBytesPerFile;

            if ($current !== [] && ($exceedsCount || $exceedsBytes)) {
                $chunks[] = $current;
                $current = [];
                $currentSize = $baseSize;
            }

            $current[] = $url;
            $currentSize += $entrySize;
        }

        if ($current !== []) {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * @param  list<array{loc:string,lastmod:string,changefreq:string}>  $urls
     */
    private function renderUrlset(array $urls): string
    {
        $sb = $this->urlsetHeader();
        foreach ($urls as $url) {
            $sb .= $this->renderUrlEntry($url);
        }
        $sb .= $this->urlsetFooter();

        return $sb;
    }

    /**
     * @param  array{loc:string,lastmod:string,changefreq:string}  $url
     */
    private function renderUrlEntry(array $url): string
    {
        return '<url>'
            .'<loc>'.$this->escape($url['loc']).'</loc>'
            .'<lastmod>'.$url['lastmod'].'</lastmod>'
            .'<changefreq>'.$url['changefreq'].'</changefreq>'
            .'</url>';
    }

    private function urlsetHeader(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    }

    private function urlsetFooter(): string
    {
        return '</urlset>';
    }

    /**
     * @param  list<string>  $childFiles
     */
    private function renderSitemapIndex(array $childFiles, string $lastmod): string
    {
        $sb = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($childFiles as $file) {
            $sb .= '<sitemap>'
                .'<loc>'.$this->escape($this->buildUrl('/'.$file)).'</loc>'
                .'<lastmod>'.$lastmod.'</lastmod>'
                .'</sitemap>';
        }
        $sb .= '</sitemapindex>';

        return $sb;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
