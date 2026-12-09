<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Testing report issue 006: the About Us page still carried another
 * company's copy (Neighborhood Publications) and no JMOR body content.
 * Restore the approved JMOR about copy and keep the approved feature image.
 */
return new class extends Migration
{
    private const LINK = 'about-us';

    private const FOUNDING_YEAR = 1993;

    private const IMAGE = 'assets/images/pages/jmor-mission.jpg';

    public function up(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        $page = DB::table('pages')->where('link', self::LINK)->first();

        if (! $page) {
            return;
        }

        $description = (string) $page->description;

        if (str_contains($description, 'Neighborhood Publications') || trim($description) === '') {
            DB::table('pages')->where('id', $page->id)->update([
                'description' => self::content(),
                'meta_title' => 'About Us | The JMOR Connection, Inc.',
                'meta_keywords' => 'JMOR about, IT support New Jersey, since 1993, technology partner',
                'meta_description' => 'Learn about The JMOR Connection, Inc., serving New Jersey homes and businesses since 1993 with reliable IT support and technology solutions.',
            ]);
        }

        if (trim((string) $page->image) === '') {
            DB::table('pages')->where('id', $page->id)->update(['image' => self::IMAGE]);
        }
    }

    public function down(): void
    {
        // Content restoration is intentionally not reversible.
    }

    private static function content(): string
    {
        $years = now()->year - self::FOUNDING_YEAR;

        return str_replace('{{years}}', (string) $years, <<<'HTML'
<p>The JMOR Connection, Inc. is dedicated to providing solutions and services that keep your business running smoothly. We bring you the latest and most reliable technology available, and we solve your problem right the first time.</p>
<p>Having over {{years}} years of experience, we care more about helping our clients solve their issues than about whether we are making money. We believe in security, trust, integrity, and professionalism. We understand the challenges of running a day-to-day service business, and we are not afraid to be different or to think outside the box.</p>
<p>Our clients and our community come first. We want them to know that we are here today, tomorrow, and for their future technology needs. We ask every client the same question: are you willing to sacrifice quality and service for price?</p>
<p>Serving New Jersey homes and businesses since 1993, we build long-term relationships grounded in <a href="/network-cyber-security-internet-safety">network security</a>, reliable <a href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection">IT support</a>, and practical guidance for <a href="/we-serve">homes and businesses</a> across the region.</p>
<p>Learn more about <a href="/our-mission">our mission</a>, read <a href="/why-choose-jmor">why clients choose JMOR</a>, or <a href="/contact">contact our New Jersey team</a> today.</p>
HTML);
    }
};
