<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `login_attempts`: ip, email, success BOOL, attempted_at — для троттлинга.
     * Requirements: 7.10, 20.9
     */
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45);
            $table->string('email', 254);
            $table->boolean('success')->default(false);
            $table->timestamp('attempted_at')->useCurrent();

            $table->index(['ip', 'attempted_at'], 'login_attempts_ip_time_index');
            $table->index(['email', 'attempted_at'], 'login_attempts_email_time_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};
