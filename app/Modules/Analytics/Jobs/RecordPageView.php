<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Jobs;

use App\Modules\Analytics\Models\PageView;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Записать просмотр страницы в таблицу page_views.
 *
 * Диспатчится из middleware TrackPageView через ->afterResponse(),
 * чтобы запись не блокировала ответ пользователю (Requirement 17.2).
 */
final class RecordPageView implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        private readonly string $path,
        private readonly ?int $userId,
        private readonly string $ipHash,
        private readonly string $sessionId,
        private readonly Carbon $viewedAt,
    ) {
    }

    public function handle(): void
    {
        try {
            PageView::query()->create([
                'path'       => $this->path,
                'user_id'    => $this->userId,
                'ip_hash'    => $this->ipHash,
                'session_id' => $this->sessionId,
                'viewed_at'  => $this->viewedAt,
            ]);
        } catch (Throwable $e) {
            // Сбой записи аналитики не должен влиять на пользовательский опыт —
            // только логируется. Запросы к /admin отчётов учтут пропуски как «нет данных».
            Log::warning('RecordPageView failed', [
                'path'    => $this->path,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
