<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `reviews`: id, kind ENUM('product','shop'), product_id FK NULL,
     *  user_id FK, rating TINYINT (1..5), text (10..2000),
     *  status ENUM('pending','approved','rejected','deleted'),
     *  rejection_reason (5..500, NULL если не отклонён), created_at.
     * CHECK rating BETWEEN 1 AND 5 — Requirement 12.4.
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->enum('kind', ['product', 'shop']);
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('text');
            $table->enum('status', ['pending', 'approved', 'rejected', 'deleted'])
                ->default('pending');
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamps();

            $table->index('product_id');
            $table->index('user_id');
            $table->index('status');
            $table->index(['kind', 'status']);
        });

        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_check CHECK (rating BETWEEN 1 AND 5)');
        } elseif ($driver === 'sqlite') {
            // Recreate the table with the CHECK constraint baked in (SQLite
            // does not support adding CHECK constraints after creation).
            DB::statement('CREATE TABLE reviews__tmp (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                kind TEXT NOT NULL CHECK (kind IN (\'product\',\'shop\')),
                product_id INTEGER NULL REFERENCES products(id) ON DELETE CASCADE,
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
                text TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT \'pending\' CHECK (status IN (\'pending\',\'approved\',\'rejected\',\'deleted\')),
                rejection_reason TEXT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            )');
            DB::statement('INSERT INTO reviews__tmp SELECT id, kind, product_id, user_id, rating, text, status, rejection_reason, created_at, updated_at FROM reviews');
            DB::statement('DROP TABLE reviews');
            DB::statement('ALTER TABLE reviews__tmp RENAME TO reviews');

            DB::statement('CREATE INDEX reviews_product_id_index ON reviews(product_id)');
            DB::statement('CREATE INDEX reviews_user_id_index ON reviews(user_id)');
            DB::statement('CREATE INDEX reviews_status_index ON reviews(status)');
            DB::statement('CREATE INDEX reviews_kind_status_index ON reviews(kind, status)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
