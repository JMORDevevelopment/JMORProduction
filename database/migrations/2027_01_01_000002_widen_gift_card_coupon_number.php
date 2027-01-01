<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * coupon_number was TINYTEXT (255 bytes) while the form allows 255
     * characters. Widen it to VARCHAR(255) so 255 characters always fit and
     * the character limit matches the column. Existing values are unchanged.
     */
    public function up(): void
    {
        if (! Schema::hasTable('gift_card') || ! Schema::hasColumn('gift_card', 'coupon_number')) {
            return;
        }

        Schema::table('gift_card', function (Blueprint $table): void {
            $table->string('coupon_number', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('gift_card') || ! Schema::hasColumn('gift_card', 'coupon_number')) {
            return;
        }

        Schema::table('gift_card', function (Blueprint $table): void {
            $table->tinyText('coupon_number')->nullable()->change();
        });
    }
};
