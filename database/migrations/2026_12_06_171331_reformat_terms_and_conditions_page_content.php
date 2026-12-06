<?php

use App\Support\TermsPageContentFix;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reformat the Terms and Conditions page body: strip Word/Outlook paste
     * markup (MsoNormal, tab nbsp runs) and rebuild as paragraphs, section
     * headings, and lists. Correct legacy ourprintconnection.com references.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        TermsPageContentFix::apply();
    }

    /**
     * Content correction is intentionally not reversible.
     */
    public function down(): void
    {
        //
    }
};
