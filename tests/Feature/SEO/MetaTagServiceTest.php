<?php

declare(strict_types=1);

namespace Tests\Feature\SEO;

use App\Modules\Content\Models\Page;
use App\Modules\SEO\Services\MetaTagService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Покрывает задачу 18.2 (MetaTagService) — Requirement 21.1:
 * Title (30..60), Description (70..160), уникальность пары
 * (meta_title, meta_description) на уровне сайта.
 */
final class MetaTagServiceTest extends TestCase
{
    use RefreshDatabase;

    private MetaTagService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MetaTagService();
    }

    /**
     * Создаёт meta_title заданной длины из латинских символов.
     */
    private function title(int $length): string
    {
        return str_repeat('a', $length);
    }

    /**
     * Создаёт meta_description заданной длины из латинских символов.
     */
    private function description(int $length): string
    {
        return str_repeat('b', $length);
    }

    public function test_validate_throws_when_title_is_shorter_than_30_chars(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->validate(
            $this->title(29),
            $this->description(100)
        );
    }

    public function test_validate_accepts_title_at_lower_bound_30_chars(): void
    {
        $this->service->validate(
            $this->title(30),
            $this->description(100)
        );

        $this->addToAssertionCount(1);
    }

    public function test_validate_accepts_title_at_upper_bound_60_chars(): void
    {
        $this->service->validate(
            $this->title(60),
            $this->description(100)
        );

        $this->addToAssertionCount(1);
    }

    public function test_validate_throws_when_title_is_longer_than_60_chars(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->validate(
            $this->title(61),
            $this->description(100)
        );
    }

    public function test_validate_throws_when_description_is_shorter_than_70_chars(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->validate(
            $this->title(40),
            $this->description(69)
        );
    }

    public function test_validate_accepts_description_at_lower_bound_70_chars(): void
    {
        $this->service->validate(
            $this->title(40),
            $this->description(70)
        );

        $this->addToAssertionCount(1);
    }

    public function test_validate_accepts_description_at_upper_bound_160_chars(): void
    {
        $this->service->validate(
            $this->title(40),
            $this->description(160)
        );

        $this->addToAssertionCount(1);
    }

    public function test_validate_throws_when_description_is_longer_than_160_chars(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->validate(
            $this->title(40),
            $this->description(161)
        );
    }

    public function test_ensure_unique_passes_when_no_rows_match(): void
    {
        // База чистая — ни одна пара ещё не сохранена.
        $this->service->ensureUnique(
            $this->title(40),
            $this->description(100)
        );

        $this->addToAssertionCount(1);
    }

    public function test_ensure_unique_passes_when_only_title_or_description_matches_partially(): void
    {
        $title = $this->title(40);
        $description = $this->description(100);

        Page::query()->create([
            'slug'             => 'about',
            'title'            => 'About',
            'body'             => 'body',
            'meta_title'       => $title,
            // Описание отличается — пара не совпадает.
            'meta_description' => $this->description(120),
            'is_published'     => true,
        ]);

        $this->service->ensureUnique($title, $description);

        $this->addToAssertionCount(1);
    }

    public function test_ensure_unique_throws_when_page_has_matching_pair(): void
    {
        $title = $this->title(40);
        $description = $this->description(100);

        Page::query()->create([
            'slug'             => 'about',
            'title'            => 'About',
            'body'             => 'body',
            'meta_title'       => $title,
            'meta_description' => $description,
            'is_published'     => true,
        ]);

        $this->expectException(DomainException::class);

        $this->service->ensureUnique($title, $description);
    }

    public function test_ensure_unique_skips_excluded_row_during_update(): void
    {
        $title = $this->title(40);
        $description = $this->description(100);

        $page = Page::query()->create([
            'slug'             => 'about',
            'title'            => 'About',
            'body'             => 'body',
            'meta_title'       => $title,
            'meta_description' => $description,
            'is_published'     => true,
        ]);

        // Исключаем ту самую запись — конфликт не должен возникнуть,
        // потому что это обновление существующей сущности тем же
        // значением (или с косметическими правками).
        $this->service->ensureUnique(
            $title,
            $description,
            'pages:'.$page->id
        );

        $this->addToAssertionCount(1);
    }

    public function test_ensure_unique_still_throws_when_excluded_row_is_different_entity(): void
    {
        $title = $this->title(40);
        $description = $this->description(100);

        $page = Page::query()->create([
            'slug'             => 'about',
            'title'            => 'About',
            'body'             => 'body',
            'meta_title'       => $title,
            'meta_description' => $description,
            'is_published'     => true,
        ]);

        // Исключаем «другую» запись (не ту, что владеет парой) —
        // конфликт обязан сработать, потому что владелец пары не исключён.
        $this->expectException(DomainException::class);

        $this->service->ensureUnique(
            $title,
            $description,
            'pages:'.($page->id + 1)
        );
    }
}
