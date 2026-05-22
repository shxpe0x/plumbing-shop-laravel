<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Content\Models\BlogPost;
use Illuminate\View\View;

/**
 * BlogController — блог Storefront (Req 11.7–11.9).
 *
 *  - index   — постранично 10 статей, сортировка по published_at desc.
 *  - show    — статья + до 6 связанных товаров.
 *  - 404 для несуществующего slug со ссылкой на /blog (Req 11.9).
 */
final class BlogController extends Controller
{
    public function index(): View
    {
        $posts = BlogPost::query()
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('blog.index', [
            'posts' => $posts,
        ]);
    }

    public function show(string $slug)
    {
        $post = BlogPost::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with(['products', 'author'])
            ->first();

        if ($post === null) {
            return response()->view('blog.not-found', [], 404);
        }

        return view('blog.show', [
            'post'             => $post,
            'relatedProducts'  => $post->products,
        ]);
    }
}
