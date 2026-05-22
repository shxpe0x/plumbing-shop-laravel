<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Banner;
use App\Modules\Catalog\Services\ImagePipelineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * AdminBannerController — CRUD баннеров главной страницы (Req 1.1, 1.3, 1.6).
 *
 * Поля: title, image_path, link_url, sort_order, is_published.
 * Применение публикации/снятия на Storefront ≤60 сек (Req 1.3, 1.6) — через
 * `Cache::flush()` после сохранения.
 */
final class AdminBannerController extends Controller
{
    public function __construct(private readonly ImagePipelineService $pipeline)
    {
    }

    public function index(): View
    {
        $banners = Banner::query()->orderBy('position')->orderByDesc('id')->paginate(20);

        return view('admin.banners.index', ['banners' => $banners]);
    }

    public function create(): View
    {
        return view('admin.banners.form', ['banner' => new Banner()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validate($request);

        $imagePath = $this->processImage($request);
        if ($imagePath !== null) {
            $data['image_path'] = $imagePath;
        }

        $data['is_published'] = (bool) ($data['is_published'] ?? false);
        if ($data['is_published'] && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        Banner::create($data);
        $this->invalidateCache();

        return redirect()->route('admin.banners.index')->with('status', 'Баннер создан.');
    }

    public function edit(int $id): View
    {
        return view('admin.banners.form', [
            'banner' => Banner::query()->findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $banner = Banner::query()->findOrFail($id);
        $data = $this->validate($request);

        $imagePath = $this->processImage($request);
        if ($imagePath !== null) {
            $data['image_path'] = $imagePath;
        }

        $data['is_published'] = (bool) ($data['is_published'] ?? false);
        if ($data['is_published'] && $banner->published_at === null) {
            $data['published_at'] = now();
        }

        $banner->update($data);
        $this->invalidateCache();

        return redirect()->route('admin.banners.index')->with('status', 'Баннер обновлён.');
    }

    public function destroy(int $id): RedirectResponse
    {
        Banner::query()->findOrFail($id)->delete();
        $this->invalidateCache();

        return redirect()->route('admin.banners.index')->with('status', 'Баннер удалён.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validate(Request $request): array
    {
        return $request->validate([
            'title'        => ['required', 'string', 'min:1', 'max:200'],
            'subtitle'     => ['nullable', 'string', 'max:300'],
            'link_url'     => ['nullable', 'string', 'max:500'],
            'position'     => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['nullable', 'boolean'],
            'image'        => [
                'nullable',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:5120',
            ],
        ]);
    }

    private function processImage(Request $request): ?string
    {
        $file = $request->file('image');
        if ($file === null) {
            return null;
        }

        $publicDisk = Storage::disk('public');
        $relativeDir = 'banners';
        $publicDisk->makeDirectory($relativeDir);
        $absoluteDir = $publicDisk->path($relativeDir);

        $tmpName = 'banner-'.Str::random(12).'.'.($file->extension() ?: 'bin');
        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.$tmpName;
        $file->move(sys_get_temp_dir(), $tmpName);

        $result = $this->pipeline->process($tmpPath, $absoluteDir);
        @unlink($tmpPath);

        return $relativeDir.'/'.basename($result['webp']);
    }

    private function invalidateCache(): void
    {
        Cache::flush();
    }
}
