<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `blog_post_products`: post_id FK, product_id FK, position.
     * До 6 связанных товаров на статью — Requirement 11.8.
     */
    public function up(): void
    {
        Schema::create('blog_post_products', function (Blueprint $table) {
            $table->foreignId('post_id')
                ->constrained('blog_posts')
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);

            $table->primary(['post_id', 'product_id']);
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_post_products');
    }
};
