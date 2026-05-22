<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 76: SEO — мета-теги
// Validates: Requirements 21.1

namespace Tests\Feature\Properties\SEO;

use App\Modules\SEO\Services\MetaTagService;
use Eris\Generator;
use Eris\TestTrait;
use InvalidArgumentException;
use Tests\TestCase;

final class Property76MetaTagsTest extends TestCase
{
    use TestTrait;

    public function test_validate_throws_on_lengths_outside_30_60_for_title_or_70_160_for_description(): void
    {
        $service = new MetaTagService();

        $this
            ->forAll(
                Generator\choose(0, 100),
                Generator\choose(0, 200),
            )
            ->then(function (int $tlen, int $dlen) use ($service): void {
                $title = str_repeat('A', $tlen);
                $desc  = str_repeat('B', $dlen);

                $titleOk = $tlen >= 30 && $tlen <= 60;
                $descOk  = $dlen >= 70 && $dlen <= 160;
                $valid = $titleOk && $descOk;

                if ($valid) {
                    $service->validate($title, $desc);
                    $this->assertTrue(true);
                } else {
                    try {
                        $service->validate($title, $desc);
                        $this->fail("Невалидные длины {$tlen}/{$dlen} прошли валидацию");
                    } catch (InvalidArgumentException) {
                        $this->assertTrue(true);
                    }
                }
            });
    }
}
