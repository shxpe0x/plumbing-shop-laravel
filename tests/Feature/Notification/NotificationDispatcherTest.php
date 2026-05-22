<?php

declare(strict_types=1);

namespace Tests\Feature\Notification;

use App\Modules\AdminPanel\Models\Setting;
use App\Modules\Notification\Jobs\SendEmailJob;
use App\Modules\Notification\Jobs\SendSmsJob;
use App\Modules\Notification\Models\Notification;
use App\Modules\Notification\Services\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Covers task 8.1: NotificationDispatcher idempotency, SMS gating and
 * job dispatch persistence.
 *
 * Acceptance criteria exercised here (Requirements 6.7, 6.8, 14.5–14.7):
 *  - Repeated email() calls for the same (kind, template, target, id) that
 *    already has a `sent` row return the same record without creating a
 *    duplicate row or dispatching another job.
 *  - sms() suppresses dispatch and persists nothing when the recipient
 *    phone is empty or `settings.sms_enabled = false`.
 *  - Once `sms_enabled = true` and a phone is provided, sms() persists a
 *    `notifications` row and queues a job.
 */
final class NotificationDispatcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_dispatch_is_idempotent_after_send(): void
    {
        Mail::fake();
        $dispatcher = new NotificationDispatcher();

        // First dispatch: row is created, job runs synchronously (sync queue),
        // notification flips to `sent` after Mail::raw is called.
        $first = $dispatcher->email(
            to: 'customer@example.com',
            template: 'order_created',
            payload: ['subject' => 'Order #1', 'body' => 'Thanks for the order'],
            target: 'order',
            targetId: 1,
        );

        $this->assertSame('sent', $first->fresh()->status, 'sync queue should mark the row as sent.');
        $this->assertSame(1, Notification::query()->count());

        // Second dispatch with identical (kind, template, target, target_id)
        // must short-circuit and return the same row.
        $second = $dispatcher->email(
            to: 'customer@example.com',
            template: 'order_created',
            payload: ['subject' => 'Order #1 (duplicate)', 'body' => 'Should not be sent'],
            target: 'order',
            targetId: 1,
        );

        $this->assertSame($first->id, $second->id, 'idempotent dispatch should return the same record.');
        $this->assertSame(1, Notification::query()->count(), 'no duplicate notifications row should be created.');
    }

    public function test_sms_is_skipped_when_sms_disabled_globally(): void
    {
        Bus::fake([SendSmsJob::class]);
        $dispatcher = new NotificationDispatcher();

        $settings = Setting::current();
        $settings->sms_enabled = false;
        $settings->save();

        $result = $dispatcher->sms(
            to: '+79991234567',
            template: 'order_created',
            payload: ['text' => 'Order #1 placed'],
            target: 'order',
            targetId: 1,
        );

        $this->assertNull($result, 'sms() must return null when sms_enabled is false.');
        $this->assertSame(0, Notification::query()->count(), 'no row should be persisted when SMS is disabled.');
        Bus::assertNotDispatched(SendSmsJob::class);
    }

    public function test_sms_is_skipped_when_phone_is_empty(): void
    {
        Bus::fake([SendSmsJob::class]);
        $dispatcher = new NotificationDispatcher();

        $settings = Setting::current();
        $settings->sms_enabled = true;
        $settings->save();

        $result = $dispatcher->sms(
            to: '   ',
            template: 'order_created',
            payload: ['text' => 'Order #1 placed'],
            target: 'order',
            targetId: 1,
        );

        $this->assertNull($result, 'sms() must return null when the phone is empty.');
        $this->assertSame(0, Notification::query()->count());
        Bus::assertNotDispatched(SendSmsJob::class);
    }

    public function test_sms_is_dispatched_when_enabled_with_phone(): void
    {
        $dispatcher = new NotificationDispatcher();

        $settings = Setting::current();
        $settings->sms_enabled = true;
        $settings->save();

        $notification = $dispatcher->sms(
            to: '+79991234567',
            template: 'order_created',
            payload: ['text' => 'Order #1 placed'],
            target: 'order',
            targetId: 1,
        );

        $this->assertNotNull($notification, 'sms() must persist a row when enabled with a phone.');
        $this->assertSame(1, Notification::query()->count());
        $this->assertSame('sms', $notification->kind);
        $this->assertSame('order_created', $notification->template);
        // QUEUE_CONNECTION=sync → the job has already executed synchronously.
        $this->assertSame('sent', $notification->fresh()->status);
        $this->assertGreaterThanOrEqual(1, $notification->fresh()->attempts);
    }

    public function test_email_job_metadata_is_correct(): void
    {
        $job = new SendEmailJob(notificationId: 42, to: 'a@b.c', template: 'tpl', payload: []);

        $this->assertSame(4, $job->tries, 'tries must be 4 (Requirement 14.6).');
        $this->assertSame([60, 300, 900], $job->backoff(), 'backoff schedule must be 60s/5m/15m.');
    }

    public function test_sms_job_metadata_is_correct(): void
    {
        $job = new SendSmsJob(notificationId: 42, to: '+79991234567', template: 'tpl', payload: []);

        $this->assertSame(4, $job->tries, 'tries must be 4 (Requirement 14.6).');
        $this->assertSame([60, 300, 900], $job->backoff(), 'backoff schedule must be 60s/5m/15m.');
    }
}
