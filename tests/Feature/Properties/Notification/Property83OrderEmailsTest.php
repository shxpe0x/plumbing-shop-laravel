<?php

declare(strict_types=1);

// Feature: plumbing-shop, Integration: уведомления о заказе через очередь
// Validates: Requirements 6.7, 6.8, 14.5, 14.7 (task 8.3)

namespace Tests\Feature\Properties\Notification;

use App\Modules\AdminPanel\Models\Setting;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use App\Modules\Notification\Jobs\SendEmailJob;
use App\Modules\Notification\Jobs\SendSmsJob;
use App\Modules\Notification\Models\Notification;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class Property83OrderEmailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_creation_dispatches_email_job_and_sms_when_enabled(): void
    {
        Queue::fake();

        // Включаем SMS в настройках, чтобы оба jobs встали в очередь.
        $settings = Setting::current();
        $settings->sms_enabled = true;
        $settings->save();

        $cart = $this->app->make(CartService::class);
        $product = Product::factory()->create(['price' => '100.00', 'stock' => 5, 'is_published' => true]);
        $cart->add($product->id, 1);

        // Place order через CheckoutController.
        $this->post('/checkout', [
            'full_name'      => 'Иван Иванов',
            'phone'          => '+71234567890',
            'email'          => 'iv@example.com',
            'address'        => 'Москва, ул. 1',
            'payment_method' => Order::PAYMENT_ONLINE,
        ]);

        $order = Order::query()->first();
        $this->assertNotNull($order);

        // Должна быть запись в notifications со status=queued и одна job.
        $this->assertDatabaseHas('notifications', [
            'kind' => 'email',
            'template' => 'order_created',
            'target' => 'order',
            'target_id' => $order->id,
        ]);

        Queue::assertPushed(SendEmailJob::class);
        Queue::assertPushed(SendSmsJob::class);
    }

    public function test_sms_skipped_when_settings_sms_disabled(): void
    {
        Queue::fake();

        $settings = Setting::current();
        $settings->sms_enabled = false;
        $settings->save();

        $cart = $this->app->make(CartService::class);
        $product = Product::factory()->create(['price' => '100.00', 'stock' => 5, 'is_published' => true]);
        $cart->add($product->id, 1);

        $this->post('/checkout', [
            'full_name'      => 'Иван Иванов',
            'phone'          => '+71234567890',
            'email'          => 'iv@example.com',
            'address'        => 'Москва, ул. 1',
            'payment_method' => Order::PAYMENT_ONLINE,
        ]);

        Queue::assertPushed(SendEmailJob::class);
        Queue::assertNotPushed(SendSmsJob::class);
    }
}
