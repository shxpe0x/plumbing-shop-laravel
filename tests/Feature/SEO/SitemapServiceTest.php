<?php

declare(strict_types=1);

namespace Tests\Feature\SEO;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Content\Models\BlogPost;
use App\Modules\SEO\Services\SitemapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Покрывает задачу 18.3 (SitemapService) — Requirements 21.4, 21.5.
 *
 * Не тестирует отдельно расписание: оно регистрируется один раз в
 * `routes/console.php` (`Schedule::command('seo:sitemap')->daily()`).
 */
final class SitemapServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Чистая директория sitemap в каждом тесте, чтобы прошлые
        // запуски не влияли на проверки.
        Storage::disk('local')->deleteDirectory(SitemapService::STORAGE_DIRECTORY);
    }

    public function test_generate_writes_single_sitemap_file_under_storage_app_sitemap(): void
    {
        $service = new SitemapService();

        $path = $service->generate();

        $disk = Storage::disk('local');
        $relative = SitemapService::STORAGE_DIRECTORY.'/'.SitemapService::INDEX_FILE;

        $this->assertTrue(
            $disk->exists($relative),
            'Файл sitemap.xml должен лежать в storage/app/sitemap/.'
        );
        $this->assertSame($disk->path($relative), $path);

        $xml = $disk->get($relative);
        $this->assertNotNull($xml);
        $this->assertStringStartsWith('<?xml', $xml);
        $this->assertStringContainsString('<urlset', $xml);
        $this->assertStringContainsString('</urlset>', $xml);
    }

    public function test_generate_includes_seeded_categories_products_and_blog_posts(): void
    {
        $category = Category::query()->create([
            'parent_id' => null,
            'name'      => 'Смесители',
            'slug'      => 'smesiteli',
            'position'  => 1,
        ]);

        $product = Product::query()->create([
            'sku'          => 'SKU-PUB-1',
            'name'         => 'Кран кухонный',
            'brand'        => 'Grohe',
            'slug'         => 'kran-kuhonnyy',
            'description'  => 'desc',
            'price'        => '199.99',
            'stock'        => 5,
            'category_id'  => $category->id,
            'availability' => 'in_stock',
            'is_published' => true,
            'published_at' => now(),
        ]);

        // Неопубликованный товар — не должен попасть в sitemap.
        Product::query()->create([
            'sku'          => 'SKU-DRAFT-1',
            'name'         => 'Черновик',
            'brand'        => 'Grohe',
            'slug'         => 'draft-product',
            'description'  => null,
            'price'        => '99.00',
            'stock'        => 0,
            'category_id'  => $category->id,
            'availability' => 'on_order',
            'is_published' => false,
            'published_at' => null,
        ]);

        $post = BlogPost::query()->create([
            'title'        => 'Как выбрать смеситель',
            'slug'         => 'kak-vybrat-smesitel',
            'body'         => 'body',
            'category'     => BlogPost::CATEGORY_CHOICE,
            'author_id'    => null,
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        // Неопубликованная статья — не должна попасть в sitemap.
        BlogPost::query()->create([
            'title'        => 'Драфт',
            'slug'         => 'draft-post',
            'body'         => 'body',
            'category'     => BlogPost::CATEGORY_CARE,
            'author_id'    => null,
            'is_published' => false,
            'published_at' => null,
        ]);

        (new SitemapService())->generate();

        $xml = Storage::disk('local')->get(
            SitemapService::STORAGE_DIRECTORY.'/'.SitemapService::INDEX_FILE
        );
        $this->assertNotNull($xml);

        $this->assertStringContainsString('/catalog/'.$category->slug, $xml);
        $this->assertStringContainsString('/product/'.$product->slug, $xml);
        $this->assertStringContainsString('/blog/'.$post->slug, $xml);

        // Неопубликованные сущности не попадают.
        $this->assertStringNotContainsString('/product/draft-product', $xml);
        $this->assertStringNotContainsString('/blog/draft-post', $xml);

        // Должны присутствовать lastmod и changefreq.
        $this->assertStringContainsString('<lastmod>', $xml);
        $this->assertStringContainsString('<changefreq>', $xml);
    }

    public function test_generate_creates_sitemap_index_when_url_count_exceeds_limit(): void
    {
        // Создаём 5 категорий, потом понижаем лимит до 2 URL/файл —
        // эквивалентно «>50 000 URL» по логике, но без необходимости
        // создавать 50 001 запись (Requirement 21.5).
        for ($i = 1; $i <= 5; $i++) {
            Category::query()->create([
                'parent_id' => null,
                'name'      => 'Категория '.$i,
                'slug'      => 'cat-split-'.$i,
                'position'  => $i,
            ]);
        }

        $service = new SitemapService();
        $service->setMaxUrlsPerFile(2);

        $service->generate();

        $disk = Storage::disk('local');
        $indexRelative = SitemapService::STORAGE_DIRECTORY.'/'.SitemapService::INDEX_FILE;
        $xml = $disk->get($indexRelative);

        $this->assertNotNull($xml);
        $this->assertStringContainsString('<sitemapindex', $xml, 'Должен быть индексный файл при превышении лимита.');
        $this->assertStringContainsString('</sitemapindex>', $xml);

        // Должны существовать минимум 3 чанка (5 URL / 2 = 3 файла).
        $this->assertTrue($disk->exists(SitemapService::STORAGE_DIRECTORY.'/sitemap-1.xml'));
        $this->assertTrue($disk->exists(SitemapService::STORAGE_DIRECTORY.'/sitemap-2.xml'));
        $this->assertTrue($disk->exists(SitemapService::STORAGE_DIRECTORY.'/sitemap-3.xml'));

        // Сумма URL по чанкам = 5.
        $totalUrls = 0;
        foreach ([1, 2, 3] as $n) {
            $chunkXml = $disk->get(SitemapService::STORAGE_DIRECTORY.'/sitemap-'.$n.'.xml');
            $this->assertNotNull($chunkXml);
            $this->assertStringStartsWith('<?xml', $chunkXml);
            $totalUrls += substr_count($chunkXml, '<url>');
        }
        $this->assertSame(5, $totalUrls);
    }

    public function test_generate_is_idempotent_and_overwrites_previous_artifacts(): void
    {
        // Первый запуск с разбиением — оставляет sitemap-1.xml, sitemap-2.xml...
        for ($i = 1; $i <= 3; $i++) {
            Category::query()->create([
                'parent_id' => null,
                'name'      => 'Idem '.$i,
                'slug'      => 'idem-'.$i,
                'position'  => $i,
            ]);
        }
        $first = new SitemapService();
        $first->setMaxUrlsPerFile(1);
        $first->generate();

        $disk = Storage::disk('local');
        $this->assertTrue($disk->exists(SitemapService::STORAGE_DIRECTORY.'/sitemap-1.xml'));

        // Второй запуск — лимит большой, должна остаться только sitemap.xml,
        // старые sitemap-N.xml не должны зависнуть.
        (new SitemapService())->generate();

        $this->assertTrue($disk->exists(SitemapService::STORAGE_DIRECTORY.'/'.SitemapService::INDEX_FILE));
        $this->assertFalse(
            $disk->exists(SitemapService::STORAGE_DIRECTORY.'/sitemap-1.xml'),
            'После повторной генерации без разбиения старые чанки должны быть удалены.'
        );
    }
}
