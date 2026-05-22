<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Дополнительные поля профиля пользователя:
     *  - birthday DATE NULL — дата рождения;
     *  - gender VARCHAR(10) NULL — пол: m|f|other;
     *  - marketing_consent BOOLEAN — согласие на рекламные рассылки.
     *
     * Поля address и last_login_at уже существуют в исходной миграции
     * 0001_01_01_000000_create_users_table — они не дублируются.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'birthday')) {
                $table->date('birthday')->nullable()->after('phone');
            }
            if (! Schema::hasColumn('users', 'gender')) {
                $table->string('gender', 10)->nullable()->after('birthday');
            }
            if (! Schema::hasColumn('users', 'marketing_consent')) {
                $table->boolean('marketing_consent')->default(false)->after('subscribed_to_news');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'marketing_consent')) {
                $table->dropColumn('marketing_consent');
            }
            if (Schema::hasColumn('users', 'gender')) {
                $table->dropColumn('gender');
            }
            if (Schema::hasColumn('users', 'birthday')) {
                $table->dropColumn('birthday');
            }
        });
    }
};
