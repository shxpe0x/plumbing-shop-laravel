<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Колонка `external_url` для product_images — позволяет хранить прямые URL
     * (например, на Unsplash CDN) для демо-данных, без необходимости заливать
     * файлы в storage. В шаблонах используется как первый источник изображения,
     * а `path` — как фоллбек для загруженных файлов.
     */
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table): void {
            if (! Schema::hasColumn('product_images', 'external_url')) {
                $table->string('external_url', 1000)->nullable()->after('path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table): void {
            if (Schema::hasColumn('product_images', 'external_url')) {
                $table->dropColumn('external_url');
            }
        });
    }
};
