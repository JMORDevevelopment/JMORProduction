<?php

use App\Support\MetaKeywords;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rebuild every blog meta_keywords value as a ", " separated list of
     * trimmed keywords, splitting on commas alone first. The admin tags
     * field hydrates on commas, so un-normalised values such as
     * "community,technology,…" collapsed into a single chip.
     */
    public function up(): void
    {
        if (! Schema::hasTable('blog')) {
            return;
        }

        DB::table('blog')
            ->whereNotNull('meta_keywords')
            ->chunkById(200, function ($blogs): void {
                foreach ($blogs as $blog) {
                    $keywords = MetaKeywords::join($blog->meta_keywords);

                    if ($keywords !== $blog->meta_keywords) {
                        // At this point in the migration order the published
                        // column still has ON UPDATE CURRENT_TIMESTAMP, so an
                        // update would reset the publish date. Assign the
                        // column to itself to keep the stored value.
                        DB::table('blog')
                            ->where('id', $blog->id)
                            ->update([
                                'meta_keywords' => $keywords,
                                'published' => DB::raw('published'),
                            ]);
                    }
                }
            });
    }

    /**
     * Normalisation is intentionally not reversible.
     */
    public function down(): void
    {
        //
    }
};
