<?php

declare(strict_types=1);

namespace App\Modules\Notification\Services;

use App\Modules\AdminPanel\Models\Setting;
use App\Modules\Notification\Jobs\SendEmailJob;
use App\Modules\Notification\Jobs\SendSmsJob;
use App\Modules\Notification\Models\Notification;

/**
 * Low-level dispatcher that records a `notifications` row and queues the
 * corresponding email/SMS job.
 *
 * Two key invariants implemented here:
 *
 *  1. **Idempotency** — repeated requests for the same logical notification
 *     (same `kind` + `target` + `target_id` + `template`) that already has
 *     `status = sent` are short-circuited: the existing row is returned
 *     and no new job is dispatched. This protects against duplicate
 *     deliveries on event replay (e.g. a queued listener retried, an
 *     order created event re-broadcast).
 *
 *  2. **Channel gating for SMS** — outgoing SMS is suppressed when the
 *     recipient phone is empty or when `settings.sms_enabled = false`.
 *     In that case `null` is returned and no row is persisted, matching
 *     Requirements 6.8 and 14.7. Email has no analogous gate.
 *
 * The `target` enum mirrors the `notifications` schema and accepts
 * `order | user | feedback`. `target_id` is the foreign id of the related
 * domain object (or 0 when the dispatch has no domain anchor).
 *
 * Validates: Requirements 6.7, 6.8, 14.5, 14.6, 14.7.
 */
final class NotificationDispatcher
{
    /**
     * Queue an email notification (or return the existing one if already sent).
     *
     * @param  array<string, mixed>  $payload  Template payload (`subject`, `body`, ...)
     * @param  string  $target  One of `order|user|feedback`.
     * @param  int  $targetId  Related domain id, or 0 if not applicable.
     */
    public function email(
        string $to,
        string $template,
        array $payload,
        string $target = 'user',
        int $targetId = 0,
    ): Notification {
        $existing = $this->findSent('email', $template, $target, $targetId, $to);
        if ($existing !== null) {
            return $existing;
        }

        $notification = $this->record('email', $to, $template, $payload, $target, $targetId);

        SendEmailJob::dispatch(
            $notification->id,
            $to,
            $template,
            $notification->payload ?? [],
        );

        return $notification;
    }

    /**
     * Queue an SMS notification, subject to channel gating.
     *
     * Returns `null` (and persists nothing) when:
     *  - the recipient phone is empty (Requirement 6.8/14.7), or
     *  - global `settings.sms_enabled` is false (Requirement 6.8/14.7).
     *
     * Otherwise the contract matches {@see self::email()}.
     *
     * @param  array<string, mixed>  $payload  Template payload (`text`, ...)
     */
    public function sms(
        string $to,
        string $template,
        array $payload,
        string $target = 'user',
        int $targetId = 0,
    ): ?Notification {
        if (trim($to) === '') {
            return null;
        }

        if (! Setting::current()->sms_enabled) {
            return null;
        }

        $existing = $this->findSent('sms', $template, $target, $targetId, $to);
        if ($existing !== null) {
            return $existing;
        }

        $notification = $this->record('sms', $to, $template, $payload, $target, $targetId);

        SendSmsJob::dispatch(
            $notification->id,
            $to,
            $template,
            $notification->payload ?? [],
        );

        return $notification;
    }

    private function findSent(
        string $kind,
        string $template,
        string $target,
        int $targetId,
        string $to,
    ): ?Notification {
        return Notification::query()
            ->where('kind', $kind)
            ->where('template', $template)
            ->where('target', $target)
            ->where('target_id', $targetId)
            ->where('to', $to)
            ->where('status', 'sent')
            ->orderBy('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function record(
        string $kind,
        string $to,
        string $template,
        array $payload,
        string $target,
        int $targetId,
    ): Notification {
        // Snapshot the recipient inside payload so jobs and audit trails
        // remain self-contained even if the dispatcher arguments are lost.
        $payload = array_merge(['to' => $to], $payload);

        return Notification::query()->create([
            'kind' => $kind,
            'to' => $to,
            'template' => $template,
            'payload' => $payload,
            'target' => $target,
            'target_id' => $targetId,
            'status' => 'queued',
            'attempts' => 0,
        ]);
    }
}
