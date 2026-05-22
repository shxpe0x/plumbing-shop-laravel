<?php

declare(strict_types=1);

namespace App\Modules\Notification\Jobs;

use App\Modules\Notification\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Queue job that delivers an SMS previously scheduled by
 * {@see \App\Modules\Notification\Services\NotificationDispatcher::sms()}.
 *
 * Retry policy mirrors {@see SendEmailJob} and follows Requirements 6.8
 * and 14.7. The actual SMS gateway integration is intentionally a stub at
 * this stage — the job logs the outgoing message and treats success as
 * delivery. The integration with a real gateway is a follow-up concern
 * that does not affect the persistence/idempotency contract surfaced
 * by the dispatcher.
 *
 * The dispatcher is responsible for the precondition checks (phone
 * presence and `settings.sms_enabled`); by the time this job runs, the
 * notification row already exists and SMS dispatch is authorised.
 */
final class SendSmsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /** Maximum number of attempts (Requirement 14.6). */
    public int $tries = 4;

    /**
     * @param  int  $notificationId  Foreign key into `notifications`.
     * @param  string  $to  Recipient phone number (E.164 or `8XXXXXXXXXX`).
     * @param  string  $template  Logical template identifier.
     * @param  array<string, mixed>  $payload  Rendered SMS payload.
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
            return;
        }

        $notification->attempts = (int) $notification->attempts + 1;
        $notification->last_attempt_at = Carbon::now();
        $notification->save();

        try {
            $text = (string) ($this->payload['text'] ?? '');

            // Stub gateway integration — recorded into the application log
            // so that ops can verify dispatch in non-production environments.
            Log::info('SMS dispatched', [
                'to' => $this->to,
                'template' => $this->template,
                'text' => $text,
            ]);

            $notification->status = 'sent';
            $notification->last_error = null;
            $notification->save();
        } catch (Throwable $e) {
            $notification->last_error = self::truncate($e->getMessage());
            $notification->save();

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
        return mb_substr($message, 0, 65000);
    }
}
