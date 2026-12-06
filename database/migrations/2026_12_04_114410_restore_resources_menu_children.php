<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Resources must be a dropdown of its existing menu children, not a bare link
 * to the /social Coming Soon stub.
 *
 * The label restore recreated Resources as a new top-level row but left the
 * historical children parented to a deleted parent id. This only reattaches
 * those existing orphaned rows and points the Resources destination at the
 * blog. It does not insert menu content.
 */
return new class extends Migration
{
    /** Historical Resources id from the July 2026 dump. */
    private const LEGACY_RESOURCES_ID = 8;

    private const SEE_ALL_URL = 'blog';

    public function up(): void
    {
        if (! Schema::hasTable('menu')) {
            return;
        }

        $resourcesId = $this->findResourcesRow();

        if (! $resourcesId) {
            return;
        }

        $this->reattachOrphanedChildren($resourcesId);

        DB::table('menu')
            ->where('id', $resourcesId)
            ->update(['url' => self::SEE_ALL_URL]);
    }

    public function down(): void
    {
        $resourcesId = $this->findResourcesRow();

        if (! $resourcesId) {
            return;
        }

        DB::table('menu')
            ->where('id', $resourcesId)
            ->update(['url' => 'social']);
    }

    private function findResourcesRow(): ?int
    {
        $row = DB::table('menu')
            ->where('parent_id', 0)
            ->where(function ($query) {
                $query->where('title', 'Resources')
                    ->orWhere('url', 'social')
                    ->orWhere('url', self::SEE_ALL_URL);
            })
            ->orderByRaw("CASE WHEN title = 'Resources' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        return $row ? (int) $row->id : null;
    }

    private function reattachOrphanedChildren(int $resourcesId): void
    {
        if ($resourcesId === self::LEGACY_RESOURCES_ID) {
            return;
        }

        $legacyParentExists = DB::table('menu')
            ->where('id', self::LEGACY_RESOURCES_ID)
            ->exists();

        if ($legacyParentExists) {
            return;
        }

        DB::table('menu')
            ->where('parent_id', self::LEGACY_RESOURCES_ID)
            ->where('id', '!=', $resourcesId)
            ->update(['parent_id' => $resourcesId]);
    }
};
