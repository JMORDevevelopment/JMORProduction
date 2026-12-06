<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ISSUE 001: primary navigation destinations.
 *
 * - /we-serve existed as a menu target but its CMS row had no body copy.
 * - /solutions was hard-wired to the Coming Soon placeholder and the menu
 *   entry had an empty URL, so the primary nav item linked nowhere useful.
 *
 * Restores real page content for both destinations, points the Solutions
 * menu entry at /solutions, and repairs the broken "Ai" child link so no
 * primary navigation destination is unfinished at launch.
 *
 * Menu rows are updated in place only: every environment that ships this
 * navigation already has the We Serve / Solutions entries, and tests seed
 * fixtures before calling up() so inserts are not required here.
 */
return new class extends Migration
{
    private const WE_SERVE_LINK = 'we-serve';

    private const SOLUTIONS_LINK = 'solutions';

    private const AI_LINK = 'ai-solutions-for-businesses-consumers-safe-secure-ai-integrations-in-nj-and-beyond';

    public function up(): void
    {
        if (! Schema::hasTable('pages') || ! Schema::hasTable('menu')) {
            return;
        }

        $weServeId = $this->ensurePage(
            self::WE_SERVE_LINK,
            'We Serve',
            self::weServeContent(),
            'Industries and organizations The JMOR Connection serves across New Jersey, including attorneys, CPA firms, dentists, manufacturers, and more.',
            'who we serve, industries we serve, NJ IT support by industry, JMOR clients'
        );

        $solutionsId = $this->ensurePage(
            self::SOLUTIONS_LINK,
            'Solutions',
            self::solutionsContent(),
            'Explore JMOR technology solutions for New Jersey businesses and homes: cybersecurity, firewalls, technical relocation, custom-built systems, AI integrations, and IT support.',
            'IT solutions NJ, cybersecurity solutions, firewall UTM, technical relocation, custom IT solutions, AI solutions NJ'
        );

        DB::table('menu')
            ->where('parent_id', 0)
            ->where(function ($query) {
                $query->where('title', 'We Serve')->orWhere('url', self::WE_SERVE_LINK);
            })
            ->update([
                'title' => 'We Serve',
                'url' => self::WE_SERVE_LINK,
                'page_id' => $weServeId,
                'menu_type' => 'Pages',
            ]);

        DB::table('menu')
            ->where('parent_id', 0)
            ->where(function ($query) {
                $query->where('title', 'Solutions')->orWhere('url', self::SOLUTIONS_LINK);
            })
            ->update([
                'title' => 'Solutions',
                'url' => self::SOLUTIONS_LINK,
                'page_id' => $solutionsId,
                'menu_type' => 'Pages',
            ]);

        DB::table('menu')
            ->where('url', 'ai')
            ->where('parent_id', '>', 0)
            ->update([
                'url' => self::AI_LINK,
                'title' => 'AI Solutions',
            ]);
    }

    public function down(): void
    {
        DB::table('menu')
            ->where('parent_id', 0)
            ->where('title', 'Solutions')
            ->where('url', self::SOLUTIONS_LINK)
            ->update([
                'url' => '',
                'page_id' => 0,
                'menu_type' => '',
            ]);

        DB::table('pages')
            ->where('link', self::SOLUTIONS_LINK)
            ->where('name', 'Solutions')
            ->delete();

        DB::table('pages')
            ->where('link', self::WE_SERVE_LINK)
            ->where('description', self::weServeContent())
            ->update(['description' => '']);
    }

    private function ensurePage(string $link, string $name, string $description, string $metaDescription, string $metaKeywords): int
    {
        $page = DB::table('pages')->where('link', $link)->first();

        if ($page) {
            $updates = [];

            if (trim((string) $page->description) === '') {
                $updates['description'] = $description;
            }

            if (trim((string) $page->meta_description) === '') {
                $updates['meta_description'] = $metaDescription;
            }

            if (trim((string) $page->meta_keywords) === '') {
                $updates['meta_keywords'] = $metaKeywords;
            }

            if (trim((string) $page->meta_title) === '') {
                $updates['meta_title'] = $name;
            }

            if ($updates !== []) {
                DB::table('pages')->where('id', $page->id)->update($updates);
            }

            return (int) $page->id;
        }

        return (int) DB::table('pages')->insertGetId([
            'link' => $link,
            'name' => $name,
            'priority' => 0,
            'slider_status' => 0,
            'menu_location' => 0,
            'description' => $description,
            'image' => '',
            'form_id' => 0,
            'meta_title' => $name,
            'meta_keywords' => $metaKeywords,
            'meta_description' => $metaDescription,
            'menu_status' => 1,
        ]);
    }

    private function weServeContent(): string
    {
        return <<<'HTML'
<h3>Technology support shaped around how you work</h3>
<p>The JMOR Connection, Inc. has served New Jersey homes and businesses since 1993. We build long-term relationships with clients across a wide range of industries&mdash;tailoring networks, security, and day-to-day IT support to the way each organization actually operates.</p>
<p>Select your industry to see how we help peers in your field:</p>
<ul>
<li><a href="/attorneys-law-firms">Attorneys &amp; Law Firms</a> &mdash; secure document handling, reliable networks, and responsive support for client-facing practices.</li>
<li><a href="/cpa-firms">CPA Firms &amp; Accountants</a> &mdash; protected financial data, stable systems during tax season, and compliance-minded infrastructure.</li>
<li><a href="/dentists">Dentists</a> &mdash; uptime for practice management, imaging, and patient-facing workstations.</li>
<li><a href="/general-practice-doctors">General Practice Doctors</a> &mdash; dependable connectivity and safeguarded records for busy practices.</li>
<li><a href="/fast-food-restaurants">Fast Food Restaurants</a> &mdash; point-of-sale reliability and network support that keeps service moving.</li>
<li><a href="/manufacturers">Manufacturers</a> &mdash; industrial network stability, endpoint protection, and on-site response.</li>
<li><a href="/office-managers">Office Managers</a> &mdash; a single local team for the everyday technology your office depends on.</li>
<li><a href="/packages/home">Homes &amp; families</a> &mdash; home network, Wi-Fi, backup, and device support from technicians who show up.</li>
</ul>
<p>Not sure where you fit? <a href="/contact">Contact us</a> and we will map the right mix of support for your home or business.</p>
HTML;
    }

    private function solutionsContent(): string
    {
        return <<<'HTML'
<h3>Complete technology solutions for New Jersey</h3>
<p>From cybersecurity and firewalls to custom-built workstations, AI integrations, and full IT support, The JMOR Connection delivers practical solutions that keep homes and businesses running securely and efficiently.</p>
<h4>Security &amp; infrastructure</h4>
<ul>
<li><a href="/network-cyber-security-internet-safety">Network Cyber Security &amp; Internet Safety</a> &mdash; layered protection for users, devices, and data.</li>
<li><a href="/hardware-firewalls-and-utm-devices">Hardware Firewalls &amp; UTM Devices</a> &mdash; appliance-based filtering, VPN, and threat defense.</li>
<li><a href="/ai-solutions-for-businesses-consumers-safe-secure-ai-integrations-in-nj-and-beyond">AI Solutions for Businesses &amp; Consumers</a> &mdash; safe, secure AI integrations with human oversight.</li>
</ul>
<h4>Build, move &amp; support</h4>
<ul>
<li><a href="/custom-built-technology-solutions-in-nj">Custom Built Technology Solutions in NJ</a> &mdash; systems designed to your needs and budget.</li>
<li><a href="/custom-built-solutions">Custom Built Solutions</a> &mdash; custom PCs and servers with a 3-year warranty.</li>
<li><a href="/technical-relocation-services">Technical Relocation Services</a> &mdash; planned moves that protect your equipment and uptime.</li>
<li><a href="/nj-technical-relocation-services">NJ Technical Relocation Services</a> &mdash; local relocation support across New Jersey.</li>
<li><a href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection">IT Support Solutions for NJ Businesses and Homes</a> &mdash; maintenance, monitoring, backup, and on-site help.</li>
<li><a href="/remote-employee-engagement-solutions">Remote Employee Engagement Solutions</a> &mdash; hosted phone, sharing, and remote-work tooling.</li>
<li><a href="/covid19-remote-friendly-support-service">COVID19 Remote Friendly Support Service</a> &mdash; remote-ready support for distributed teams.</li>
</ul>
<p>Ready to talk through the right solution? <a href="/request-information">Request information</a> or <a href="/contact">contact our New Jersey team</a>.</p>
HTML;
    }
};
