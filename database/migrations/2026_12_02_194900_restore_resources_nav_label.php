<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ISSUE 005: primary navigation labels.
 *
 * The Resources entry had been renamed to "Social" with an empty URL, so the
 * label reported by the testing report was missing from the primary nav and
 * the item linked to the site root. Restores the production label and points
 * it at the /social destination that already exists as a named route.
 *
 * Any leftover empty-URL "Social" twin is removed so only one Resources row
 * remains in the primary nav. Media Relations is intentionally left pointing
 * at media-resources: that is the live route (media-relations has never been
 * registered in this app).
 */
return new class extends Migration
{
    private const RESOURCES_URL = 'social';

    public function up(): void
    {
        if (! Schema::hasTable('menu')) {
            return;
        }

        $row = DB::table('menu')
            ->where('parent_id', 0)
            ->where(function ($query) {
                $query->where('title', 'Resources')
                    ->orWhere('title', 'Social')
                    ->orWhere('url', self::RESOURCES_URL);
            })
            ->orderByRaw("CASE WHEN title = 'Resources' THEN 0 WHEN url = 'social' THEN 1 ELSE 2 END")
            ->orderBy('position')
            ->orderBy('id')
            ->first();

        if ($row) {
            DB::table('menu')
                ->where('id', $row->id)
                ->update([
                    'title' => 'Resources',
                    'url' => self::RESOURCES_URL,
                    'menu_type' => 'Pages',
                ]);

            DB::table('menu')
                ->where('parent_id', 0)
                ->where('id', '!=', $row->id)
                ->where(function ($query) {
                    $query->where('title', 'Social')
                        ->orWhere(function ($query) {
                            $query->where('title', 'Resources')
                                ->where('url', '!=', self::RESOURCES_URL);
                        });
                })
                ->delete();

            return;
        }

        DB::table('menu')->insert([
            'parent_id' => 0,
            'title' => 'Resources',
            'url' => self::RESOURCES_URL,
            'position' => 6,
            'group_id' => 1,
            'menu_type' => 'Pages',
            'page_id' => 0,
        ]);
    }

    public function down(): void
    {
        DB::table('menu')
            ->where('parent_id', 0)
            ->where('title', 'Resources')
            ->where('url', self::RESOURCES_URL)
            ->delete();

        DB::table('menu')->insert([
            'parent_id' => 0,
            'title' => 'Social',
            'url' => '',
            'position' => 6,
            'group_id' => 1,
            'menu_type' => 'Pages',
            'page_id' => 0,
        ]);
    }
};
