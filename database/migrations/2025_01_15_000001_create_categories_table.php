<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `categories`: id, parent_id NULL FK→categories.id, name (1..100),
     *  slug UNIQUE, position INT, created_at.
     *  Уникальность (parent_id, name) — Requirement 13.7.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['parent_id', 'name'], 'categories_parent_name_unique');
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
