<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every table that stores a publish date.
     *
     * @var array<int, string>
     */
    private array $tables = [
        'blog',
        'brand_guidelines',
        'case_studies',
        'category_radio_show',
        'events',
        'media_resouces',
        'media_video',
        'news',
        'press_releases',
        'radio_show',
        'random_acts',
        'random_acts_of_kindness',
        'recommended',
        'testimony_form',
        'transaction',
    ];

    /**
     * Remove ON UPDATE CURRENT_TIMESTAMP and DEFAULT CURRENT_TIMESTAMP from
     * every published column. The column becomes nullable with no default, so
     * the application must always write the date itself. Existing values are
     * not changed.
     */
    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'published')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->timestamp('published')->nullable()->change();
            });
        }
    }

    /**
     * Restore the original column definition.
     */
    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'published')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->timestamp('published')->useCurrent()->useCurrentOnUpdate()->change();
            });
        }
    }
};
