<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Content\Models\BlogPost;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\PageVersion;
use App\Modules\Content\Services\HtmlSanitizer;
use App\Modules\Review\Models\Review;
use App\Modules\Notification\Services\NotificationDispatcher;
use App\Modules\SEO\Services\SlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * AdminContentController — раздел «Контент» (Req 15.1–15.6, 12.6, 12.7).
 *
 * Доступ: middleware role:administrator,content_manager.
 *
 * Безопасность: пользовательский HTML (поле `body` страниц и постов блога)
 * прогоняется через {@see HtmlSanitizer} перед сохранением — компрометация
 * учётной записи Content_Manager не должна превращаться в stored XSS на
 * витрине (см. Req 17 / 20.3).
 */
final class AdminContentController extends Controller
{
    public function __construct(
        private readonly SlugService $slugs,
        private readonly NotificationDispatcher $notifier,
        private readonly HtmlSanitizer $sanitizer,
    ) {
    }

    // ---- Pages -----------------------------------------------------------

    public function pagesIndex(): View
    {
        $pages = Page::query()->orderBy('slug')->get();

        return view('admin.content.pages-index', ['pages' => $pages]);
    }

    public function pageEdit(string $slug): View
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();

        return view('admin.content.page-edit', ['page' => $page]);
    }

    public function pageUpdate(Request $request, string $slug): RedirectResponse
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'min:1', 'max:200'],
            'body'             => ['required', 'string', 'max:50000'],
            'meta_title'       => ['required', 'string', 'min:30', 'max:60'],
            'meta_description' => ['required', 'string', 'min:70', 'max:160'],
            'is_published'     => ['nullable', 'boolean'],
        ]);

        $page = Page::query()->where('slug', $slug)->firstOrFail();
        $page->fill([
            'title'            => $data['title'],
            'body'             => $this->sanitizer->clean($data['body']),
            'meta_title'       => $data['meta_title'],
            'meta_description' => $data['meta_description'],
            'is_published'     => (bool) ($data['is_published'] ?? false),
        ])->save();

        // Snapshot текущей версии для предпросмотра (Req 15.1).
        PageVersion::create([
            'page_id'    => $page->id,
            'body'       => $page->body,
            'created_at' => now(),
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('status', 'Страница обновлена.');
    }

    // ---- Blog ------------------------------------------------------------

    public function blogIndex(): View
    {
        $posts = BlogPost::query()->orderByDesc('id')->paginate(20);

        return view('admin.content.blog-index', ['posts' => $posts]);
    }

    public function blogCreate(): View
    {
        return view('admin.content.blog-form', ['post' => new BlogPost()]);
    }

    public function blogStore(Request $request): RedirectResponse
    {
        $data = $this->validateBlog($request);
        $data['slug']     = $this->slugs->ensureUnique($this->slugs->generate($data['title']), 'blog_posts');
        $data['author_id'] = $request->user()->id;
        $data['is_published'] = (bool) ($request->input('is_published') ?? false);
        if ($data['is_published']) {
            $data['published_at'] = now();
        }

        BlogPost::create($data);

        return redirect()->route('admin.blog.index')->with('status', 'Статья создана.');
    }

    public function blogEdit(int $id): View
    {
        return view('admin.content.blog-form', [
            'post' => BlogPost::query()->findOrFail($id),
        ]);
    }

    public function blogUpdate(Request $request, int $id): RedirectResponse
    {
        $post = BlogPost::query()->findOrFail($id);
        $data = $this->validateBlog($request);
        if ($data['title'] !== $post->title) {
            $data['slug'] = $this->slugs->ensureUnique(
                $this->slugs->generate($data['title']),
                'blog_posts',
                excludeId: $post->id,
            );
        }
        $data['is_published'] = (bool) ($request->input('is_published') ?? false);
        if ($data['is_published'] && $post->published_at === null) {
            $data['published_at'] = now();
        }

        $post->update($data);

        return redirect()->route('admin.blog.index')->with('status', 'Статья обновлена.');
    }

    public function blogDestroy(int $id): RedirectResponse
    {
        BlogPost::query()->findOrFail($id)->delete();

        return back()->with('status', 'Статья удалена.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBlog(Request $request): array
    {
        $data = $request->validate([
            'title'    => ['required', 'string', 'min:1', 'max:200'],
            'body'     => ['required', 'string', 'max:50000'],
            'category' => ['required', 'in:'.implode(',', BlogPost::CATEGORIES)],
        ]);

        // Чистим HTML на входе — даже от Content_Manager (defence in depth).
        $data['body'] = $this->sanitizer->clean($data['body']);

        return $data;
    }

    // ---- Reviews moderation ---------------------------------------------

    public function reviewsIndex(Request $request): View
    {
        $reviews = Review::query()
            ->where('status', $request->query('status', Review::STATUS_PENDING))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->appends($request->query());

        return view('admin.content.reviews-index', ['reviews' => $reviews]);
    }

    public function reviewApprove(int $id): RedirectResponse
    {
        $review = Review::query()->findOrFail($id);
        $review->status = Review::STATUS_APPROVED;
        $review->save();

        // Уведомление автору (Req 12.6).
        if ($author = $review->user) {
            $this->notifier->email(
                $author->email,
                'review_approved',
                ['review_id' => $review->id],
                target: 'user',
                targetId: $author->id,
            );
        }

        return back()->with('status', 'Отзыв опубликован.');
    }

    public function reviewReject(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $review = Review::query()->findOrFail($id);
        $review->status           = Review::STATUS_REJECTED;
        $review->rejection_reason = $data['rejection_reason'];
        $review->save();

        if ($author = $review->user) {
            $this->notifier->email(
                $author->email,
                'review_rejected',
                ['review_id' => $review->id, 'reason' => $data['rejection_reason']],
                target: 'user',
                targetId: $author->id,
            );
        }

        return back()->with('status', 'Отзыв отклонён.');
    }

    public function reviewDelete(int $id): RedirectResponse
    {
        $review = Review::query()->findOrFail($id);
        $review->status = Review::STATUS_DELETED;
        $review->save();

        return back()->with('status', 'Отзыв удалён.');
    }
}
