<?php

use App\Support\PrivacyPolicyContentFix;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Testing report issue 041: correct wrong domain, remove unrelated
     * Chamber remarketing copy, update the effective date, fix grammar.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        PrivacyPolicyContentFix::apply();
    }

    /**
     * Content correction is intentionally not reversible.
     */
    public function down(): void
    {
        //
    }
};
