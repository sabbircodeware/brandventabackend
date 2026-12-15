<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Bookings used to ride on the Services toggle. It now has its own feature
     * (a child of Services), so an existing install starts with it in whatever
     * state Services is in — nothing disappears or appears on upgrade. A fresh
     * install has no features rows yet; FeatureSeeder creates them.
     */
    public function up(): void
    {
        $services = DB::table('features')->where('key', 'services')->first();

        if (! $services || DB::table('features')->where('key', 'bookings')->exists()) {
            return;
        }

        DB::table('features')->insert([
            'key' => 'bookings',
            'label' => 'Bookings (service booking requests inbox)',
            'is_enabled' => $services->is_enabled,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::flush();
    }

    public function down(): void
    {
        DB::table('features')->where('key', 'bookings')->delete();

        Cache::flush();
    }
};
