<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The published column was created with ON UPDATE CURRENT_TIMESTAMP.
     * Any later edit to a blog row (for example a meta keywords update)
     * replaced its publish date with the current time.
     */
    public function up(): void
    {
        if (! Schema::hasTable('blog')) {
            return;
        }

        Schema::table('blog', function (Blueprint $table) {
            $table->timestamp('published')->useCurrent()->change();
        });
    }

    /**
     * Restore the original column definition.
     */
    public function down(): void
    {
        if (! Schema::hasTable('blog')) {
            return;
        }

        Schema::table('blog', function (Blueprint $table) {
            $table->timestamp('published')->useCurrent()->useCurrentOnUpdate()->change();
        });
    }
};
