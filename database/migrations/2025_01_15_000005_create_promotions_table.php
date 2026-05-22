<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `promotions`: id, product_id FK NULL, kind ENUM('temporary','daily'),
     *  discount_percent (1..99) OR discount_fixed DECIMAL(10,2) (0.01..price),
     *  starts_at, ends_at, is_published.
     *  CHECK (ends_at > starts_at) — Requirement 13.10.
     */
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->cascadeOnDelete();
            $table->enum('kind', ['temporary', 'daily']);
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->decimal('discount_fixed', 10, 2)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->index('product_id');
            $table->index('is_published');
            $table->index(['starts_at', 'ends_at']);
        });

        // CHECK constraint — supported on MySQL 8.0 and SQLite (since 3.3).
        // Wrapped in driver detection to allow gracefully skipping on drivers
        // that don't support it.
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE promotions ADD CONSTRAINT promotions_dates_check CHECK (ends_at > starts_at)');
        } elseif ($driver === 'sqlite') {
            // SQLite supports CHECK only at table-creation time. Recreate the
            // table with the constraint included.
            DB::statement('CREATE TABLE promotions__tmp (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                product_id INTEGER NULL REFERENCES products(id) ON DELETE CASCADE,
                kind TEXT NOT NULL CHECK (kind IN (\'temporary\',\'daily\')),
                discount_percent INTEGER NULL,
                discount_fixed NUMERIC NULL,
                starts_at DATETIME NOT NULL,
                ends_at DATETIME NOT NULL,
                is_published INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                CHECK (ends_at > starts_at)
            )');
            DB::statement('INSERT INTO promotions__tmp SELECT id, product_id, kind, discount_percent, discount_fixed, starts_at, ends_at, is_published, created_at, updated_at FROM promotions');
            DB::statement('DROP TABLE promotions');
            DB::statement('ALTER TABLE promotions__tmp RENAME TO promotions');

            // Recreate indexes lost during table swap.
            DB::statement('CREATE INDEX promotions_product_id_index ON promotions(product_id)');
            DB::statement('CREATE INDEX promotions_is_published_index ON promotions(is_published)');
            DB::statement('CREATE INDEX promotions_starts_at_ends_at_index ON promotions(starts_at, ends_at)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
