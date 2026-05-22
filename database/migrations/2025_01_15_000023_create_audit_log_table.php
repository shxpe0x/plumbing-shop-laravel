<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `audit_log`: id, actor_id, action, entity, entity_id, payload JSON, at.
     * Используется в Requirements 14.3, 18.3.
     */
    public function up(): void
    {
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('action', 100);
            $table->string('entity', 100);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('at')->useCurrent();

            $table->index('actor_id');
            $table->index(['entity', 'entity_id']);
            $table->index('at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};
