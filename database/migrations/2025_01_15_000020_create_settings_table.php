<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `settings` (singleton, key-value):
     *  contact_phones JSON (1..5), contact_emails JSON (1..3), address,
     *  working_hours, delivery_methods JSON, payment_methods JSON,
     *  chat_enabled BOOL, sms_enabled BOOL.
     * Requirements: 16.1, 16.6
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->json('contact_phones')->nullable();
            $table->json('contact_emails')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('working_hours', 500)->nullable();
            $table->json('delivery_methods')->nullable();
            $table->json('payment_methods')->nullable();
            $table->boolean('chat_enabled')->default(false);
            $table->boolean('sms_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
