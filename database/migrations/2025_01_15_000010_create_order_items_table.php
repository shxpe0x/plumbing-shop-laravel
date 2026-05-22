<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `order_items`: id, order_id FK, product_id FK, name_snapshot, sku_snapshot,
     *  qty INT, unit_price DECIMAL(10,2), line_total DECIMAL(12,2).
     *
     * Снимки name/sku фиксируют состояние товара на момент оформления заказа,
     * чтобы изменения справочника не искажали историю.
     * Requirement 14.8 — детальный просмотр заказа в Admin_Panel.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();
            $table->string('name_snapshot', 200);
            $table->string('sku_snapshot', 50);
            $table->unsignedSmallInteger('qty');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();

            $table->index('order_id');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
