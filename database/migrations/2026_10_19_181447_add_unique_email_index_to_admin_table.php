<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('admin')) {
            return;
        }

        $hasIndex = collect(DB::select(
            "SHOW INDEX FROM admin WHERE Key_name = 'admin_email_unique'"
        ))->isNotEmpty();

        if ($hasIndex) {
            return;
        }

        Schema::table('admin', function (Blueprint $table) {
            $table->unique('email', 'admin_email_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropUnique('admin_email_unique');
        });
    }
};
