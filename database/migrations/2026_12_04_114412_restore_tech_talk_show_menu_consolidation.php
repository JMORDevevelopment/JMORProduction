<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ISSUE 023: duplicated Tech Talk show naming.
 *
 * The Resources megamenu carried a second label, "JMOR Tech Talk Cast", that
 * pointed at the same show as the canonical "JMOR Tech Talk Show" entry under
 * JMOR Shows. Both legacy URLs already 301 to the show category feed; this
 * migration consolidates the nav label so only the Show name remains and the
 * category destination exists for the redirect target.
 */
return new class extends Migration
{
    private const SHOW_TITLE = 'JMOR Tech Talk Show';

    private const SHOW_URL = 'category-jmor-shows/jmor-tech-talk-show';

    private const CATEGORY_LINK = 'jmor-tech-talk-show';

    private const SHOWS_PARENT_TITLE = 'JMOR Shows';

    private const SHOWS_PARENT_URL = 'jmor-shows';

    public function up(): void
    {
        if (! Schema::hasTable('menu')) {
            return;
        }

        DB::table('menu')
            ->where('title', 'JMOR Tech Talk Cast')
            ->delete();

        $parentId = $this->ensureShowsParent();

        $exists = DB::table('menu')
            ->where('parent_id', $parentId)
            ->where(function ($query) {
                $query->where('title', self::SHOW_TITLE)
                    ->orWhere('url', self::SHOW_URL);
            })
            ->exists();

        if (! $exists) {
            $position = (int) DB::table('menu')
                ->where('parent_id', $parentId)
                ->max('position') + 1;

            DB::table('menu')->insert([
                'parent_id' => $parentId,
                'title' => self::SHOW_TITLE,
                'url' => self::SHOW_URL,
                'position' => $position,
                'group_id' => 1,
                'menu_type' => 'Jmor shows',
                'page_id' => 0,
            ]);
        } else {
            DB::table('menu')
                ->where('parent_id', $parentId)
                ->where(function ($query) {
                    $query->where('title', self::SHOW_TITLE)
                        ->orWhere('url', self::SHOW_URL);
                })
                ->update([
                    'title' => self::SHOW_TITLE,
                    'url' => self::SHOW_URL,
                ]);
        }

        $this->ensureCategory();
    }

    public function down(): void
    {
        $parentId = DB::table('menu')
            ->where('parent_id', 0)
            ->where(function ($query) {
                $query->where('title', self::SHOWS_PARENT_TITLE)
                    ->orWhere('url', self::SHOWS_PARENT_URL);
            })
            ->value('id');

        if ($parentId) {
            DB::table('menu')
                ->where('parent_id', $parentId)
                ->where('title', self::SHOW_TITLE)
                ->where('url', self::SHOW_URL)
                ->delete();
        }

        $resourcesId = DB::table('menu')
            ->where('parent_id', 0)
            ->where(function ($query) {
                $query->where('title', 'Resources')->orWhere('url', 'social');
            })
            ->value('id');

        if ($resourcesId) {
            DB::table('menu')->insert([
                'parent_id' => $resourcesId,
                'title' => 'JMOR Tech Talk Cast',
                'url' => self::CATEGORY_LINK,
                'position' => 10,
                'group_id' => 1,
                'menu_type' => '',
                'page_id' => 0,
            ]);
        }
    }

    private function ensureShowsParent(): int
    {
        $row = DB::table('menu')
            ->where('parent_id', 0)
            ->where(function ($query) {
                $query->where('title', self::SHOWS_PARENT_TITLE)
                    ->orWhere('url', self::SHOWS_PARENT_URL);
            })
            ->first();

        if ($row) {
            return (int) $row->id;
        }

        $position = (int) DB::table('menu')
            ->where('parent_id', 0)
            ->max('position') + 1;

        return DB::table('menu')->insertGetId([
            'parent_id' => 0,
            'title' => self::SHOWS_PARENT_TITLE,
            'url' => self::SHOWS_PARENT_URL,
            'position' => $position,
            'group_id' => 1,
            'menu_type' => 'Jmor shows',
            'page_id' => 0,
        ]);
    }

    private function ensureCategory(): void
    {
        $exists = DB::table('category_radio_show')
            ->where('link', self::CATEGORY_LINK)
            ->exists();

        if ($exists) {
            DB::table('category_radio_show')
                ->where('link', self::CATEGORY_LINK)
                ->update(['title' => self::SHOW_TITLE]);

            return;
        }

        DB::table('category_radio_show')->insert([
            'title' => self::SHOW_TITLE,
            'menu_status' => 1,
            'parent_id' => 0,
            'sub_title' => 'Weekly technology show',
            'description' => '<p>The JMOR Tech Talk Show is a weekly technology show that helps you understand how your technology is supposed to work and what to do when it doesn\'t.</p>',
            'image' => '',
            'link' => self::CATEGORY_LINK,
            'published' => '2020-06-22 21:17:26',
        ]);
    }
};
