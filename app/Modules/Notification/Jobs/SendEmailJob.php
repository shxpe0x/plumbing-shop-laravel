<?php

declare(strict_types=1);

namespace App\Modules\Notification\Jobs;

use App\Modules\Notification\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Message;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Queue job that delivers an email previously scheduled by
 * {@see \App\Modules\Notification\Services\NotificationDispatcher::email()}.
 *
 * Retry policy follows Requirements 6.7 and 14.6:
 *  - up to 4 attempts (`$tries = 4`),
 *  - exponential-ish backoff in seconds: 60s → 5m → 15m,
 *  - the worker waits the listed delay between attempts; values past the
 *    last entry reuse the last value (Laravel default).
 *
 * The job updates the corresponding `notifications` row on every attempt:
 *  - `attempts` is incremented,
 *  - `last_attempt_at` set to the moment of attempt,
 *  - `status` flipped to `sent` on success,
 *  - `last_error` populated and the exception re-thrown on failure so the
 *    worker can apply backoff. After all retries are exhausted, Laravel
 *    invokes {@see self::failed()} which marks `status = failed`.
 */
final class SendEmailJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /** Maximum number of attempts (Requirement 14.6). */
    public int $tries = 4;

    /**
     * @param  int  $notificationId  Foreign key into `notifications`.
     * @param  string  $to  Recipient email address.
     * @param  string  $template  Logical template identifier.
     * @param  array<string, mixed>  $payload  Rendered email payload.
     */
    public function __construct(
        public readonly int $notificationId,
        public readonly string $to,
        public readonly string $template,
        public readonly array $payload,
    ) {
    }

    /**
     * Per-attempt backoff in seconds (Requirement 14.6, 10.8).
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        $notification = Notification::query()->find($this->notificationId);
        if ($notification === null) {
            // The audit row was deleted out from under us — nothing to do.
            return;
        }

        $notification->attempts = (int) $notification->attempts + 1;
        $notification->last_attempt_at = Carbon::now();
        $notification->save();

        try {
            $subject = (string) ($this->payload['subject'] ?? 'Уведомление');
            $body = (string) ($this->payload['body'] ?? '');
            $to = $this->to;

            Mail::raw($body, static function (Message $m) use ($to, $subject): void {
                $m->to($to)->subject($subject);
            });

            $notification->status = 'sent';
            $notification->last_error = null;
            $notification->save();
        } catch (Throwable $e) {
            $notification->last_error = self::truncate($e->getMessage());
            $notification->save();

            // Re-throw so the queue worker counts the attempt and applies backoff.
            throw $e;
        }
    }

    /**
     * Invoked by the queue worker after all retries are exhausted.
     */
    public function failed(?Throwable $e): void
    {
        $notification = Notification::query()->find($this->notificationId);
        if ($notification === null) {
            return;
        }

        $notification->status = 'failed';
        if ($e !== null) {
            $notification->last_error = self::truncate($e->getMessage());
        }
        $notification->save();
    }

    private static function truncate(string $message): string
    {
        // The `last_error` column is TEXT (≈ 65 KB on MySQL). Truncate
        // defensively to avoid long stack traces overflowing the column.
        return mb_substr($message, 0, 65000);
    }
}
