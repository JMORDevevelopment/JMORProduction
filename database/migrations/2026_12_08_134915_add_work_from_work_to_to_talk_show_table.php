<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('talk_show') || Schema::hasColumn('talk_show', 'work_from')) {
            return;
        }

        Schema::table('talk_show', function (Blueprint $table) {
            $table->text('work_from')->nullable()->after('weblink');
            $table->text('work_to')->nullable()->after('work_from');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('talk_show') || ! Schema::hasColumn('talk_show', 'work_from')) {
            return;
        }

        Schema::table('talk_show', function (Blueprint $table) {
            $table->dropColumn(['work_from', 'work_to']);
        });
    }
};
