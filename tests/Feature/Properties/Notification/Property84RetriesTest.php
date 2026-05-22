<?php

declare(strict_types=1);

// Feature: plumbing-shop, Integration: ретраи очереди уведомлений
// Validates: Requirements 10.8, 14.6 (task 8.4)

namespace Tests\Feature\Properties\Notification;

use App\Modules\Notification\Jobs\SendEmailJob;
use App\Modules\Notification\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
use Throwable;

final class Property84RetriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_attempt_increments_attempts_and_records_error(): void
    {
        // Создаём «сырое» уведомление со status=queued.
        $notification = Notification::query()->create([
            'kind' => 'email',
            'template' => 'order_created',
            'payload' => ['subject' => 'X', 'body' => 'Y'],
            'target' => 'order',
            'target_id' => 1,
            'status' => 'queued',
            'attempts' => 0,
        ]);

        // Заставим Mail::raw() бросать.
        Mail::shouldReceive('raw')->andThrow(new \RuntimeException('SMTP down'));

        $job = new SendEmailJob(
            $notification->id,
            'a@b.example',
            'order_created',
            ['subject' => 'X', 'body' => 'Y'],
        );

        try {
            $job->handle();
            $this->fail('Job не бросил при сбое Mail');
        } catch (Throwable) {
            // ok
        }

        $fresh = $notification->fresh();
        $this->assertSame(1, $fresh->attempts);
        $this->assertNotNull($fresh->last_attempt_at);
        $this->assertNotNull($fresh->last_error);
        $this->assertStringContainsString('SMTP down', (string) $fresh->last_error);
    }

    public function test_failed_callback_marks_status_failed(): void
    {
        $notification = Notification::query()->create([
            'kind' => 'email',
            'template' => 'order_created',
            'payload' => ['subject' => 'X', 'body' => 'Y'],
            'target' => 'order',
            'target_id' => 1,
            'status' => 'queued',
            'attempts' => 4,
        ]);

        $job = new SendEmailJob(
            $notification->id,
            'a@b.example',
            'order_created',
            ['subject' => 'X', 'body' => 'Y'],
        );
        $job->failed(new \RuntimeException('Final failure'));

        $this->assertSame('failed', $notification->fresh()->status);
    }

    public function test_backoff_returns_60_300_900_seconds(): void
    {
        $job = new SendEmailJob(0, 'a@b', 'order_created', []);
        $this->assertSame([60, 300, 900], $job->backoff());
        $this->assertSame(4, $job->tries);
    }
}
