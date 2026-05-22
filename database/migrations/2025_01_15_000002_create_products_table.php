<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `products` per design.md and Requirement 13.4:
     *  id, sku UNIQUE (1..50), name (1..200), brand (1..100), slug UNIQUE,
     *  description TEXT (≤5000), price DECIMAL(10,2), stock INT UNSIGNED,
     *  category_id FK, subcategory_id FK NULL, material, color, install_type,
     *  availability ENUM('in_stock','on_order'), is_published, published_at,
     *  timestamps.
     *
     * Indexes: category_id, brand, price, is_published, (stock, is_published),
     * FULLTEXT(name, sku, brand) (only on MySQL).
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 50)->unique();
            $table->string('name', 200);
            $table->string('brand', 100);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('stock')->default(0);
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();
            $table->foreignId('subcategory_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();
            $table->string('material', 100)->nullable();
            $table->string('color', 100)->nullable();
            $table->string('install_type', 100)->nullable();
            $table->enum('availability', ['in_stock', 'on_order'])->default('in_stock');
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('category_id', 'products_category_id_index');
            $table->index('brand', 'products_brand_index');
            $table->index('price', 'products_price_index');
            $table->index('is_published', 'products_is_published_index');
            $table->index(['stock', 'is_published'], 'products_stock_is_published_index');
        });

        // FULLTEXT index is MySQL-only.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE products ADD FULLTEXT products_name_sku_brand_fulltext (name, sku, brand)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
