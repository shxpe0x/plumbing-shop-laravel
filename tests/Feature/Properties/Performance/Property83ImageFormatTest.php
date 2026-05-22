<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 83: Производительность — изображения каталога
// Validates: Requirements 22.2

namespace Tests\Feature\Properties\Performance;

use App\Modules\Catalog\Services\ImagePipelineService;
use Eris\Attributes\ErisRepeat;
use Eris\Generator;
use Eris\TestTrait;
use Tests\TestCase;

/**
 * Property 83: pipeline ограничивает ширину 1920 px и размер 300 КБ.
 *
 * Уменьшено количество итераций до 30, поскольку на каждый вызов
 * декодируется PNG ~2000×1500 px (нагрузка на GD ~25 МБ оперативки).
 * Для 100 итераций тест расходовал ≥ 2 ГБ — нереалистично для CI.
 */
final class Property83ImageFormatTest extends TestCase
{
    use TestTrait;

    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD required');
        }
        $this->workDir = sys_get_temp_dir().'/pbt-img-83-'.uniqid('', true);
        @mkdir($this->workDir, 0o775, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->workDir);
        parent::tearDown();
    }

    #[ErisRepeat(30)]
    public function test_pipeline_outputs_webp_and_jpeg_within_size_and_width_limits(): void
    {
        $service = new ImagePipelineService();

        $this
            ->forAll(
                Generator\choose(800, 2200),
                Generator\choose(600, 1500),
            )
            ->then(function (int $w, int $h) use ($service): void {
                $src = $this->createPng($w, $h);
                $result = $service->process($src, $this->workDir.'/'.uniqid());

                [$webpW] = getimagesize($result['webp']);
                [$jpegW] = getimagesize($result['jpeg']);

                $this->assertLessThanOrEqual(ImagePipelineService::MAX_WIDTH, $webpW);
                $this->assertLessThanOrEqual(ImagePipelineService::MAX_WIDTH, $jpegW);

                $this->assertLessThanOrEqual(ImagePipelineService::MAX_BYTES, filesize($result['webp']));
                $this->assertLessThanOrEqual(ImagePipelineService::MAX_BYTES, filesize($result['jpeg']));

                // Освобождаем память — GD не делает это автоматически между итерациями.
                @unlink($src);
                @unlink($result['webp']);
                @unlink($result['jpeg']);
                gc_collect_cycles();
            });
    }

    private function createPng(int $w, int $h): string
    {
        $img = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $shade = (int) round(($y / max(1, $h - 1)) * 255);
            $color = imagecolorallocate($img, $shade, 100, 200);
            imageline($img, 0, $y, $w, $y, $color !== false ? $color : 0);
        }
        $path = $this->workDir.'/src-'.uniqid().'.png';
        imagepng($img, $path);
        imagedestroy($img);

        return $path;
    }

    private function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $e) {
            if ($e === '.' || $e === '..') {
                continue;
            }
            $p = $dir.DIRECTORY_SEPARATOR.$e;
            if (is_dir($p)) {
                $this->removeDir($p);
            } else {
                @unlink($p);
            }
        }
        @rmdir($dir);
    }
}
