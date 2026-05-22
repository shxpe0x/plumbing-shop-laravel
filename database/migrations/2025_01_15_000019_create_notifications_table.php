<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `notifications`: id, kind (email|sms), template, payload JSON,
     *  target (order|user|feedback), target_id, status (queued|sent|failed),
     *  attempts, last_attempt_at, last_error.
     * Requirements: 6.7, 6.8, 14.5, 14.6, 10.8
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->enum('kind', ['email', 'sms']);
            $table->string('template', 100);
            $table->json('payload');
            $table->enum('target', ['order', 'user', 'feedback']);
            $table->unsignedBigInteger('target_id');
            $table->enum('status', ['queued', 'sent', 'failed'])->default('queued');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['target', 'target_id']);
            $table->index('status');
            $table->index(['status', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
