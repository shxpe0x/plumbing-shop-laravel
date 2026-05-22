<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `product_attrs`: id, product_id FK, name (≤100), value (≤500).
     * UNIQUE (product_id, name). До 50 строк на товар (валидация на уровне приложения).
     * Requirements: 13.4
     */
    public function up(): void
    {
        Schema::create('product_attrs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('value', 500);
            $table->timestamps();

            $table->unique(['product_id', 'name'], 'product_attrs_product_name_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_attrs');
    }
};
