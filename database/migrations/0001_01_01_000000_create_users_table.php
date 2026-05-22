<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Schema for `users` per design.md "Database Schema":
     *  - id PK, email UNIQUE NOT NULL (5..254)
     *  - password_hash (stored as `password` for Laravel Auth compatibility)
     *  - full_name (2..150 / 2..100), phone (+7XXXXXXXXXX)
     *  - role ENUM('customer','content_manager','administrator')
     *  - status ENUM('pending','active','deactivated')
     *  - email_verified_at, subscribed_to_news, last_login_at, timestamps
     * Indexes: email (unique), (role, status)
     * Requirements: 7.1, 7.2, 7.3, 7.4, 8.7, 18.2, 18.3, 18.6
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email', 254)->unique();
            $table->string('password');
            $table->string('full_name', 150);
            $table->string('phone', 20)->nullable();
            $table->enum('role', ['customer', 'content_manager', 'administrator'])
                ->default('customer');
            $table->enum('status', ['pending', 'active', 'deactivated'])
                ->default('pending');
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('subscribed_to_news')->default(false);
            $table->string('address', 500)->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['role', 'status'], 'users_role_status_index');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
