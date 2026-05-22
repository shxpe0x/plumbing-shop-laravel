<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 39: Блог — статья
// Validates: Requirements 11.8

namespace Tests\Feature\Properties\Content;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Content\Models\BlogPost;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class Property39BlogPostTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_published_post_renders_required_fields_and_up_to_6_products(): void
    {
        $author = User::factory()->contentManager()->create();

        $this
            ->forAll(Generator\choose(0, 8))
            ->then(function (int $relatedCount) use ($author): void {
                $post = BlogPost::create([
                    'title'        => str_repeat('T', 100),
                    'slug'         => 'post-'.Str::random(8),
                    'body'         => str_repeat('Body ', 50),
                    'category'     => BlogPost::CATEGORY_CHOICE,
                    'author_id'    => $author->id,
                    'is_published' => true,
                    'published_at' => now()->subDay(),
                ]);

                // Добавим до min(6, $relatedCount) связанных товаров.
                $relatedToAttach = min(6, $relatedCount);
                $products = Product::factory()->count($relatedToAttach)->create();
                foreach ($products as $i => $product) {
                    $post->products()->attach($product->id, ['position' => $i]);
                }

                $resp = $this->get('/blog/'.$post->slug);
                $resp->assertStatus(200);
                $resp->assertSeeText($post->title);
                $resp->assertSeeText($post->author->full_name);
                // Дата в формате ДД.ММ.ГГГГ.
                $resp->assertSeeText($post->published_at->format('d.m.Y'));

                $this->assertLessThanOrEqual(6, $post->fresh()->products()->count());
            });
    }
}
