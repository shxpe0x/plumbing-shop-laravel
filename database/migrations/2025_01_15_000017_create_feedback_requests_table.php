<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `feedback_requests`: id, kind (callback|contact_main|contact_compact),
     *  name, email NULL, phone NULL, subject NULL, message NULL,
     *  preferred_time NULL, status (new|processed), created_at.
     * Requirements: 10.2, 10.3, 10.5, 11.4
     */
    public function up(): void
    {
        Schema::create('feedback_requests', function (Blueprint $table) {
            $table->id();
            $table->enum('kind', ['callback', 'contact_main', 'contact_compact']);
            $table->string('name', 100);
            $table->string('email', 254)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('subject', 200)->nullable();
            $table->text('message')->nullable();
            $table->string('preferred_time', 100)->nullable();
            $table->enum('status', ['new', 'processed'])->default('new');
            $table->timestamps();

            $table->index('kind');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_requests');
    }
};
