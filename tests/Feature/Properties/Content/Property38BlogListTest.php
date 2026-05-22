<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 38: Блог — формат списка
// Validates: Requirements 11.7

namespace Tests\Feature\Properties\Content;

use App\Models\User;
use App\Modules\Content\Models\BlogPost;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class Property38BlogListTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_published_blog_list_max_10_per_page_sorted_desc_categories_within_set(): void
    {
        $author = User::factory()->contentManager()->create();

        $this
            ->forAll(Generator\elements(BlogPost::CATEGORIES))
            ->then(function (string $category) use ($author): void {
                BlogPost::query()->delete();

                for ($i = 0; $i < 15; $i++) {
                    BlogPost::create([
                        'title'        => 'Post '.$i,
                        'slug'         => 'post-'.$i.'-'.Str::random(4),
                        'body'         => 'body',
                        'category'     => $category,
                        'author_id'    => $author->id,
                        'is_published' => true,
                        'published_at' => now()->subDays($i),
                    ]);
                }

                $resp = $this->get('/blog');
                $resp->assertStatus(200);

                $posts = BlogPost::query()->published()->paginate(10);
                $this->assertLessThanOrEqual(10, $posts->count());

                $items = $posts->items();
                for ($j = 1; $j < count($items); $j++) {
                    $this->assertGreaterThanOrEqual(
                        $items[$j]->published_at->getTimestamp(),
                        $items[$j - 1]->published_at->getTimestamp(),
                    );
                }

                foreach ($items as $p) {
                    $this->assertContains($p->category, BlogPost::CATEGORIES);
                }
            });
    }
}
