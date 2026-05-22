<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `cart_items`: id, cart_id FK, product_id FK, qty INT (1..99),
     *  unit_price_snapshot DECIMAL(10,2). UNIQUE (cart_id, product_id).
     * Requirements: 5.1, 5.2, 5.6
     */
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')
                ->constrained('carts')
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('qty');
            $table->decimal('unit_price_snapshot', 10, 2);
            $table->timestamps();

            $table->unique(['cart_id', 'product_id'], 'cart_items_cart_product_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
