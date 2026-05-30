<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add `to` column to `notifications` so the dispatcher can scope idempotency
     * by recipient (see review note: «findSent теряет письма при смене email/SMS»).
     *
     * Старые записи получают `to` из `payload->to` через бэкфил.
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            if (! Schema::hasColumn('notifications', 'to')) {
                $table->string('to', 254)->nullable()->after('kind');
                $table->index(['target', 'target_id', 'kind', 'template', 'to'], 'notifications_idempotency_index');
            }
        });

        // Бэкфил `to` из payload.to для существующих строк.
        // Делаем потокобезопасно по chunkам, чтобы не нагрузить БД на больших объёмах.
        if (Schema::hasColumn('notifications', 'to')) {
            \DB::table('notifications')
                ->whereNull('to')
                ->orderBy('id')
                ->chunkById(500, function ($rows): void {
                    foreach ($rows as $row) {
                        $payload = is_string($row->payload)
                            ? (json_decode((string) $row->payload, true) ?: [])
                            : ((array) $row->payload);
                        $to = isset($payload['to']) ? (string) $payload['to'] : null;
                        if ($to !== null && $to !== '') {
                            \DB::table('notifications')->where('id', $row->id)->update(['to' => $to]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            if (Schema::hasColumn('notifications', 'to')) {
                $table->dropIndex('notifications_idempotency_index');
                $table->dropColumn('to');
            }
        });
    }
};
