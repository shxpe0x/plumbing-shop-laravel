<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 75: Безопасность — приём загружаемых файлов в Admin_Panel
// Validates: Requirements 20.7, 20.8 (плюс Property 46: 13.2, 13.3)

namespace Tests\Feature\Properties\Security;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\ProductImage;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

final class Property75FileUploadTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_invalid_file_uploads_are_rejected_valid_png_passes(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD required');
        }

        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = User::factory()->administrator()->create();
        $category = Category::factory()->create();

        $this
            ->forAll(Generator\elements([
                'valid_png',
                'php_disguised_as_png',
                'too_small',
            ]))
            ->then(function (string $kind) use ($admin, $category): void {
                $tmp = tempnam(sys_get_temp_dir(), 'pbt-img-');
                if ($tmp === false) {
                    $this->fail('tempnam failed');
                }
                $uploaded = match ($kind) {
                    'valid_png' => $this->createValidPng($tmp, 800, 600),
                    'php_disguised_as_png' => $this->createPhpFile($tmp),
                    'too_small' => $this->createValidPng($tmp, 100, 100), // < 200x200
                };

                $payload = [
                    'name' => 'Test Item',
                    'sku'  => 'TEST-'.uniqid(),
                    'brand' => 'Test',
                    'price' => '100.00',
                    'stock' => 5,
                    'category_id' => $category->id,
                ];

                $resp = $this->actingAs($admin)
                    ->from(route('admin.products.create'))
                    ->post(route('admin.products.store'), array_merge($payload, [
                        'photos' => [$uploaded],
                    ]));

                $imagesAfter = ProductImage::query()->count();

                if ($kind === 'valid_png') {
                    $resp->assertRedirect(route('admin.products.index'));
                    $this->assertGreaterThan(0, $imagesAfter,
                        'Валидный PNG не сохранён в product_images');
                } else {
                    // Должен быть отказ с per-field ошибкой.
                    $errors = session('errors')?->getBag('default')?->toArray() ?? [];
                    $this->assertNotEmpty(
                        $errors,
                        "Некорректный файл ({$kind}) принят без ошибки",
                    );
                }

                @unlink($tmp);
            });
    }

    private function createValidPng(string $path, int $w, int $h): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        $color = imagecolorallocate($img, 100, 150, 200);
        imagefilledrectangle($img, 0, 0, $w, $h, $color);
        imagepng($img, $path);
        imagedestroy($img);

        return new UploadedFile(
            $path,
            'test.png',
            'image/png',
            null,
            true, // test mode
        );
    }

    private function createPhpFile(string $path): UploadedFile
    {
        file_put_contents($path, "<?php echo 'hacked';");

        return new UploadedFile(
            $path,
            'evil.png', // расширение png, реальный тип — text/x-php
            'image/png', // заявленный MIME (попытка обмана)
            null,
            true,
        );
    }
}
