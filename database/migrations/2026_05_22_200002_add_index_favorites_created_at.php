<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Индекс под сортировку списка избранного по дате добавления (Req 8.5).
     * Запрос:
     *   SELECT * FROM favorites WHERE user_id = ? ORDER BY created_at DESC;
     * До индекса: filesort на больших объёмах. После — index range scan.
     */
    public function up(): void
    {
        Schema::table('favorites', function (Blueprint $table): void {
            $table->index(['user_id', 'created_at'], 'favorites_user_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('favorites', function (Blueprint $table): void {
            $table->dropIndex('favorites_user_created_at_index');
        });
    }
};
