<?php

namespace Database\Seeders;

use App\Modules\AdminPanel\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Ensures the singleton settings row (id = 1) exists with sensible defaults.
 *
 * Idempotent: re-running this seeder will not create additional rows because
 * {@see Setting::current()} uses firstOrCreate on the canonical id.
 *
 * Validates: Requirements 16.1, 16.6.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        Setting::current();
    }
}
