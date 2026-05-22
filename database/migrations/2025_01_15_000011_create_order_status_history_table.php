<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `order_status_history`: id, order_id FK, actor_id FK NULL, from, to, at.
     * Не пишется при отказе перехода — Requirement 14.4.
     */
    public function up(): void
    {
        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->timestamp('at')->useCurrent();
            // По дизайну (Requirement 14.3) у этой таблицы нет created_at/updated_at —
            // момент перехода фиксируется только в `at`.

            $table->index('order_id');
            $table->index('at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');
    }
};
