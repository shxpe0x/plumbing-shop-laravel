<?php

declare(strict_types=1);

namespace App\Modules\Notification\Services;

use App\Modules\Notification\Models\Notification;

/**
 * High-level notification facade used by domain modules.
 *
 * This class is a thin wrapper around {@see NotificationDispatcher} that
 * exposes use-case oriented methods (order created, password reset, ...).
 * The wiring of these methods to actual domain events lives in task 8.2
 * (see `tasks.md`); for task 8.1 we provide stable signatures so callers
 * can be implemented incrementally without churn on the dispatcher.
 *
 * The interface is consciously typed in scalars/arrays rather than domain
 * models to avoid module-level coupling at the notification boundary —
 * each caller assembles the payload it needs and hands over the relevant
 * recipient + foreign id.
 *
 * Validates: Requirements 6.7, 6.8, 7.5, 7.8, 10.3, 12.6, 12.7, 14.5, 14.7.
 */
final class Notifier
{
    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {
    }

    /**
     * Notify customer that their order was created.
     *
     * @param  array<string, mixed>  $emailPayload
     * @param  array<string, mixed>  $smsPayload
     */
    public function notifyOrderCreated(
        int $orderId,
        string $email,
        ?string $phone,
        array $emailPayload,
        array $smsPayload = [],
    ): Notification {
        $notification = $this->dispatcher->email($email, 'order_created', $emailPayload, 'order', $orderId);

        if ($phone !== null && $phone !== '') {
            $this->dispatcher->sms($phone, 'order_created', $smsPayload, 'order', $orderId);
        }

        return $notification;
    }

    /**
     * Notify customer that their order status changed.
     *
     * @param  array<string, mixed>  $emailPayload
     * @param  array<string, mixed>  $smsPayload
     */
    public function notifyOrderStatusChanged(
        int $orderId,
        string $newStatus,
        string $email,
        ?string $phone,
        array $emailPayload,
        array $smsPayload = [],
    ): Notification {
        $template = 'order_status_'.$newStatus;
        $notification = $this->dispatcher->email($email, $template, $emailPayload, 'order', $orderId);

        if ($phone !== null && $phone !== '') {
            $this->dispatcher->sms($phone, $template, $smsPayload, 'order', $orderId);
        }

        return $notification;
    }

    /**
     * Notify a user with the email-verification link.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyEmailVerification(int $userId, string $email, array $payload): Notification
    {
        return $this->dispatcher->email($email, 'email_verification', $payload, 'user', $userId);
    }

    /**
     * Notify a user with the password-reset link.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyPasswordReset(int $userId, string $email, array $payload): Notification
    {
        return $this->dispatcher->email($email, 'password_reset', $payload, 'user', $userId);
    }

    /**
     * Notify the administrator about a new feedback request.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyAdminFeedback(int $feedbackId, string $adminEmail, array $payload): Notification
    {
        return $this->dispatcher->email($adminEmail, 'admin_feedback', $payload, 'feedback', $feedbackId);
    }

    /**
     * Notify the review author about an approval/rejection decision.
     *
     * @param  array<string, mixed>  $payload
     */
    public function notifyReviewDecision(int $userId, string $email, string $decision, array $payload): Notification
    {
        $template = $decision === 'approved' ? 'review_approved' : 'review_rejected';

        return $this->dispatcher->email($email, $template, $payload, 'user', $userId);
    }
}
