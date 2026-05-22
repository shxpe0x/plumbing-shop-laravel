<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `blog_posts`: id, title (1..200), slug UNIQUE, body (≤50 000),
     *  category ENUM(...), author_id FK, is_published, published_at.
     * Requirements: 11.7, 11.8, 15.3
     */
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 200)->unique();
            $table->mediumText('body');
            $table->enum('category', [
                'choice',      // выбор сантехники
                'installation',// установка
                'care',        // уход
                'repair',      // ремонт
                'comparison',  // сравнения товаров
            ]);
            $table->foreignId('author_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('category');
            $table->index('is_published');
            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
