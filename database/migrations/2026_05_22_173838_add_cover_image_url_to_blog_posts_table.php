<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Колонка `cover_image_url` для blog_posts — обложка статьи (URL).
     * Используется на превью в блоке «Полезное для дома» на главной и
     * в списке статей блога.
     */
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table): void {
            if (! Schema::hasColumn('blog_posts', 'cover_image_url')) {
                $table->string('cover_image_url', 1000)->nullable()->after('body');
            }
        });
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table): void {
            if (Schema::hasColumn('blog_posts', 'cover_image_url')) {
                $table->dropColumn('cover_image_url');
            }
        });
    }
};
