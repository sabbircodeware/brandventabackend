<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** route name => [label, icon, sort order] — mirrors AdminMenuSeeder, for existing installs. */
    private const ITEMS = [
        'admin.industries' => ['Industries', 'building-office-2', 10],
        'admin.case-studies' => ['Case Studies', 'presentation-chart-line', 11],
    ];

    public function up(): void
    {
        // A fresh install has no sidebar yet; AdminMenuSeeder builds it whole.
        if (! DB::table('menu_items')->where('group', 'admin-sidebar')->exists()) {
            return;
        }

        foreach (self::ITEMS as $route => [$label, $icon, $sortOrder]) {
            if (DB::table('menu_items')->where('route_name', $route)->exists()) {
                continue;
            }

            DB::table('menu_items')->insert([
                'group' => 'admin-sidebar',
                'is_group' => false,
                'label' => $label,
                'icon' => $icon,
                'route_name' => $route,
                'sort_order' => $sortOrder,
                'is_active' => true,
                'is_short_menu' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Cache::forget('admin-menu:items');
        Cache::forget('admin-menu:short-items');
    }

    public function down(): void
    {
        DB::table('menu_items')->whereIn('route_name', array_keys(self::ITEMS))->delete();

        Cache::forget('admin-menu:items');
        Cache::forget('admin-menu:short-items');
    }
};
