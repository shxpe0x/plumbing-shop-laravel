<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Services\ImagePipelineService;
use Tests\TestCase;

/**
 * Покрывает задачу 21.1 — пайплайн изображений товара.
 *
 * Validates: Requirements 22.2.
 *
 * Тест работает с реальными PNG-фикстурами через GD: создаём цветной градиент
 * 3000×2000 px, пропускаем через сервис и проверяем итоговые WebP/JPEG.
 */
final class ImagePipelineServiceTest extends TestCase
{
    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension is required for ImagePipelineService tests');
        }

        $this->workDir = sys_get_temp_dir().'/plumbing-shop-img-pipeline-'.uniqid('', true);
        if (! is_dir($this->workDir) && ! mkdir($this->workDir, 0o775, true) && ! is_dir($this->workDir)) {
            $this->fail("Failed to create temp dir: {$this->workDir}");
        }
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->workDir);

        parent::tearDown();
    }

    public function test_processes_oversized_png_into_webp_and_jpeg_with_constraints(): void
    {
        $source = $this->createPng(3000, 2000, 'source');
        $destDir = $this->workDir.'/out';

        $service = new ImagePipelineService();
        $result = $service->process($source, $destDir);

        // Возвращаются оба пути и оба файла существуют.
        $this->assertArrayHasKey('webp', $result);
        $this->assertArrayHasKey('jpeg', $result);
        $this->assertFileExists($result['webp']);
        $this->assertFileExists($result['jpeg']);

        // Расширения соответствуют типу.
        $this->assertSame('webp', strtolower(pathinfo($result['webp'], PATHINFO_EXTENSION)));
        $this->assertSame('jpg', strtolower(pathinfo($result['jpeg'], PATHINFO_EXTENSION)));

        // Ширина каждого варианта ≤ 1920 px (Req 22.2: max 1920).
        [$webpW] = getimagesize($result['webp']);
        [$jpegW] = getimagesize($result['jpeg']);
        $this->assertLessThanOrEqual(ImagePipelineService::MAX_WIDTH, $webpW);
        $this->assertLessThanOrEqual(ImagePipelineService::MAX_WIDTH, $jpegW);

        // Файлы не пустые.
        $this->assertGreaterThan(0, filesize($result['webp']));
        $this->assertGreaterThan(0, filesize($result['jpeg']));

        // Бюджет 300 КБ: для простого градиента легко достигается на quality≥50.
        $this->assertLessThanOrEqual(
            ImagePipelineService::MAX_BYTES,
            filesize($result['webp']),
            'WebP file must fit into 300 KB budget',
        );
        $this->assertLessThanOrEqual(
            ImagePipelineService::MAX_BYTES,
            filesize($result['jpeg']),
            'JPEG file must fit into 300 KB budget',
        );
    }

    public function test_keeps_image_under_max_width_when_already_small(): void
    {
        $source = $this->createPng(800, 600, 'small');
        $destDir = $this->workDir.'/out-small';

        $service = new ImagePipelineService();
        $result = $service->process($source, $destDir);

        [$webpW] = getimagesize($result['webp']);
        [$jpegW] = getimagesize($result['jpeg']);

        // Узкие изображения не апскейлятся: ширина исходника сохраняется.
        $this->assertSame(800, $webpW);
        $this->assertSame(800, $jpegW);
    }

    public function test_picture_partial_renders_picture_with_webp_source_and_jpeg_fallback(): void
    {
        $html = view('partials.picture', [
            'webp'  => 'images/products/foo.webp',
            'jpeg'  => 'images/products/foo.jpg',
            'alt'   => 'Смеситель для кухни',
            'class' => 'product-thumb',
        ])->render();

        $this->assertStringContainsString('<picture>', $html);
        $this->assertStringContainsString('type="image/webp"', $html);
        $this->assertStringContainsString('foo.webp', $html);
        $this->assertStringContainsString('foo.jpg', $html);
        $this->assertStringContainsString('alt="Смеситель для кухни"', $html);
        $this->assertStringContainsString('class="product-thumb"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
    }

    public function test_picture_partial_supports_eager_loading_override(): void
    {
        $html = view('partials.picture', [
            'webp'    => '/images/banner.webp',
            'jpeg'    => '/images/banner.jpg',
            'alt'     => 'Баннер',
            'loading' => 'eager',
        ])->render();

        $this->assertStringContainsString('loading="eager"', $html);
    }

    /**
     * Создать PNG-файл указанного размера во временной директории.
     */
    private function createPng(int $width, int $height, string $name): string
    {
        $img = imagecreatetruecolor($width, $height);
        if ($img === false) {
            $this->fail('imagecreatetruecolor() failed');
        }

        // Простой градиент — даёт «сжимаемое» содержимое для теста бюджета.
        for ($y = 0; $y < $height; $y++) {
            $shade = (int) round(($y / max(1, $height - 1)) * 255);
            $color = imagecolorallocate($img, $shade, 128, 255 - $shade);
            imageline($img, 0, $y, $width, $y, $color !== false ? $color : 0);
        }

        $path = $this->workDir.'/'.$name.'.png';
        if (! imagepng($img, $path)) {
            imagedestroy($img);
            $this->fail("Failed to write fixture PNG: {$path}");
        }
        imagedestroy($img);

        return $path;
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $entries = scandir($dir) ?: [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir.DIRECTORY_SEPARATOR.$entry;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
