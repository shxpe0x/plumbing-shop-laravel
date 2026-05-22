<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 77: SEO — slug
// Validates: Requirements 21.2

namespace Tests\Feature\Properties\SEO;

use App\Modules\SEO\Services\SlugService;
use Eris\Generator;
use Eris\TestTrait;
use Tests\TestCase;

final class Property77SlugTest extends TestCase
{
    use TestTrait;

    public function test_make_returns_slug_matching_regex_and_max_length(): void
    {
        $slugger = new SlugService();

        $this
            ->forAll(Generator\elements([
                'Смесители для кухни',
                'Унитазы — серия Premium',
                'Faucet 2024 New (model)',
                'Категория № 1: смеситель для ванны',
                str_repeat('очень длинный текст ', 10),
                '!!! Привет !!!',
                'a',
                '   ',
            ]))
            ->then(function (string $title) use ($slugger): void {
                $slug = $slugger->make($title);
                $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $slug,
                    'Slug содержит запрещённые символы');
                $this->assertLessThanOrEqual(SlugService::MAX_LENGTH, strlen($slug),
                    'Slug длиннее 100 символов');
                $this->assertNotSame('', $slug);
            });
    }
}
