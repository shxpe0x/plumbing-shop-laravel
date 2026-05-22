<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `page_views`: id, path, user_id NULL, ip_hash, viewed_at, session_id.
     * Indexes: viewed_at, (session_id, viewed_at) — для расчёта Requirement 17.2.
     */
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->string('path', 500);
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('ip_hash', 64);
            $table->timestamp('viewed_at')->useCurrent();
            $table->string('session_id', 100);

            $table->index('viewed_at', 'page_views_viewed_at_index');
            $table->index(['session_id', 'viewed_at'], 'page_views_session_viewed_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
