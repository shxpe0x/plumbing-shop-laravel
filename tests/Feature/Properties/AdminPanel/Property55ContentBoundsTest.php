<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 55: Контент — границы редактора и статей блога
// Validates: Requirements 15.2, 15.3, 15.5

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property55ContentBoundsTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_blog_post_title_1_to_200_body_max_50000_enforced(): void
    {
        $cm = User::factory()->contentManager()->create();

        $this
            ->forAll(
                Generator\choose(0, 250),
                Generator\choose(0, 60_000),
            )
            ->then(function (int $titleLen, int $bodyLen) use ($cm): void {
                $payload = [
                    'title'    => $titleLen === 0 ? '' : str_repeat('T', $titleLen),
                    'body'     => $bodyLen === 0 ? '' : str_repeat('b', $bodyLen),
                    'category' => 'choice',
                ];

                $resp = $this->actingAs($cm)
                    ->from(route('admin.blog.create'))
                    ->post(route('admin.blog.store'), $payload);

                $isValid = $titleLen >= 1 && $titleLen <= 200
                    && $bodyLen >= 1 && $bodyLen <= 50_000;

                if ($isValid) {
                    $resp->assertRedirect(route('admin.blog.index'));
                } else {
                    $errors = session('errors')?->getBag('default')?->toArray() ?? [];
                    $this->assertNotEmpty($errors,
                        "Невалидные границы (title={$titleLen}, body={$bodyLen}) приняты");
                }
            });
    }
}
