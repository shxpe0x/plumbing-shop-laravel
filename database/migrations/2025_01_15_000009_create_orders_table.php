<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `orders`: id, number UNIQUE (YYYYMMDD-XXXXXX), user_id FK NULL,
     *  full_name, email, phone, address, payment_method ENUM('online','on_delivery'),
     *  comment NULL, subtotal, total, status ENUM(...), placed_at, timestamps.
     * Indexes: status, placed_at, email, phone.
     * Requirements: 6.1, 6.2, 6.5, 8.2, 14.2
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('full_name', 150);
            $table->string('email', 254);
            $table->string('phone', 20);
            $table->string('address', 500);
            $table->enum('payment_method', ['online', 'on_delivery']);
            $table->text('comment')->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('total', 12, 2);
            $table->enum('status', [
                'new',
                'processing',
                'shipped',
                'delivered',
                'completed',
                'cancelled',
            ])->default('new');
            $table->timestamp('placed_at')->useCurrent();
            $table->timestamps();

            $table->index('status');
            $table->index('placed_at');
            $table->index('email');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
