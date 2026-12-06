<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Testing report issues 006, 012 and 040:
 * - Restore a feature image on content pages rendered without one, using the
 *   approved brand imagery already shipped with the site.
 * - Restore natural contextual links on substantive pages whose imported copy
 *   lost its anchors or never had any.
 *
 * Legal policy pages are intentionally left unillustrated; a promotional
 * banner above a refund policy would be misleading.
 */
return new class extends Migration
{
    /**
     * Approved feature images for pages that render the shared page template.
     *
     * @var array<string, string>
     */
    private const IMAGES = [
        'why-choose-jmor' => 'assets/images/pages/jmor-mission.jpg',
        'cpa-firms' => 'assets/images/pages/it-service-providers.jpg',
        'dentists' => 'assets/images/pages/it-service-providers.jpg',
        'general-practice-doctors' => 'assets/images/pages/it-service-providers.jpg',
        'attorneys-law-firms' => 'assets/images/pages/it-service-providers.jpg',
        'office-managers' => 'assets/images/pages/it-service-providers.jpg',
        'manufacturers' => 'assets/images/pages/it-service-providers.jpg',
        'fast-food-restaurants' => 'assets/images/pages/it-service-providers.jpg',
        'hoa-services' => 'assets/images/pages/it-service-providers.jpg',
        'it-service-wyckoff-nj' => 'assets/images/pages/it-service-providers.jpg',
        'it-support-services-for-franklin-lakes-nj-the-jmor-connection' => 'assets/images/pages/it-service-providers.jpg',
        'print-management-solution' => 'uploads/blog/346744297Save on Printing Costs.jpg',
        'it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection' => 'assets/images/pages/it-service-providers.jpg',
        'the-jmor-tech-talk-show-fridays-5pm-est' => 'uploads/pages/980966767JMOR Tech Talk Show Icon.jpg',
        'custom-built-technology-solutions-in-nj' => 'assets/images/pages/custom-built-solutions.jpg',
        'solutions' => 'assets/images/pages/custom-built-solutions.jpg',
        'nj-technical-relocation-services' => 'assets/images/pages/technical-relocation-service.jpg',
        'the-jmor-blog' => 'assets/images/pages/technology-guides.jpg',
        'we-serve' => 'assets/images/pages/jmor-mission.jpg',
        'the-jmor-store' => 'uploads/pages/1411005178JMOR Store LogoV2.png',
        'print-management-for-schools-and-institutions-save-on-printing-costs' => 'uploads/blog/346744297Save on Printing Costs.jpg',
        'antivirus-malware-ransomware-vunerability-endpoint-management-solutions' => 'assets/images/pages/network-security.jpg',
        'flstopandshopsign' => 'assets/images/pages/it-service-providers.jpg',
        'jmor-main-instagram-page' => 'uploads/pages/1809746584John.png',
        'jmor-main-youtube' => 'uploads/pages/980966767JMOR Tech Talk Show Icon.jpg',
    ];

    /**
     * Anchor text and destination for pages with no contextual links.
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    private const LINKS = [
        ['cpa-firms', 'backup software', '/network-cyber-security-internet-safety'],
        ['cpa-firms', 'Electronic File Management System (EFM)', '/custom-built-solutions'],
        ['cpa-firms', 'Disaster Management and Recovery Plan', '/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection'],

        ['dentists', 'strong internet connection', '/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection'],
        ['dentists', 'bio-metric finger readers', '/network-cyber-security-internet-safety'],
        ['dentists', 'latest videos and video players', '/solutions'],

        ['general-practice-doctors', 'up to date firewalls', '/hardware-firewalls-and-utm-devices'],
        ['general-practice-doctors', 'Unified Communication with Video Conferencing', '/remote-employee-engagement-solutions'],
        ['general-practice-doctors', 'disaster continuity and planning', '/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection'],

        ['attorneys-law-firms', 'best backup solutions available', '/network-cyber-security-internet-safety'],
        ['attorneys-law-firms', 'printers and scanners', '/solutions'],
        ['attorneys-law-firms', 'disaster recovery programs', '/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection'],

        ['office-managers', 'powerful anti-virus technology', '/antivirus-malware-ransomware-vunerability-endpoint-management-solutions'],
        ['office-managers', 'set up firewalls', '/hardware-firewalls-and-utm-devices'],
        ['office-managers', 'moving your office to another location', '/nj-technical-relocation-services'],
        ['office-managers', 'this case study', '/case-studies'],

        ['manufacturers', 'commercial WiFi service', '/network-cyber-security-internet-safety'],
        ['manufacturers', 'custom apps', '/custom-built-solutions'],
        ['manufacturers', 'maintaining servers', '/solutions'],

        ['fast-food-restaurants', 'DIGITAL SIGNAGE', '/solutions'],
        ['fast-food-restaurants', 'Data Cabling', '/custom-built-solutions'],
        ['fast-food-restaurants', 'Content Creation Service', '/remote-employee-engagement-solutions'],

        ['hoa-services', 'ransomware', '/antivirus-malware-ransomware-vunerability-endpoint-management-solutions'],
        ['hoa-services', 'enterprise cloud backup', '/network-cyber-security-internet-safety'],
        ['hoa-services', 'Network Support Service Team', '/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection'],

        ['custom-built-technology-solutions-in-nj', 'custom form factored hardware', '/custom-built-solutions'],
        ['custom-built-technology-solutions-in-nj', 'full line of products and services', '/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection'],

        ['nj-technical-relocation-services', 'office and computer relocation', '/technical-relocation-services'],
        ['nj-technical-relocation-services', 'business relocation services', '/technical-relocation-services'],

        ['the-jmor-blog', 'professional Computer, Network, IT Support and Repair Services', '/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection'],
        ['the-jmor-blog', 'network support', '/network-cyber-security-internet-safety'],

        ['the-jmor-store', 'customer service team', '/contact'],

        ['flstopandshopsign', 'IT support, sales, service, and maintenance', '/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection'],
        ['flstopandshopsign', 'firewall protection', '/hardware-firewalls-and-utm-devices'],

        ['ai-solutions-for-businesses-consumers-safe-secure-ai-integrations-in-nj-and-beyond', 'cybersecurity', '/network-cyber-security-internet-safety'],

        ['technical-relocation-services', 'relocating business IT', '/nj-technical-relocation-services'],
        ['technical-relocation-services', 'network', '/network-cyber-security-internet-safety'],

        ['covid19-remote-friendly-support-service', 'IP Cameras', '/network-cyber-security-internet-safety'],
        ['covid19-remote-friendly-support-service', 'remote support', '/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        foreach (self::IMAGES as $link => $image) {
            DB::table('pages')
                ->where('link', $link)
                ->where(fn ($query) => $query->whereNull('image')->orWhere('image', ''))
                ->update(['image' => $image]);
        }

        foreach (self::LINKS as [$link, $anchor, $href]) {
            $this->addLink($link, $anchor, $href);
        }
    }

    public function down(): void
    {
        // Content restoration is intentionally not reversible.
    }

    private function addLink(string $pageLink, string $anchor, string $href): void
    {
        $description = DB::table('pages')
            ->where('link', $pageLink)
            ->value('description');

        if (! is_string($description) || ! str_contains($description, $anchor)) {
            return;
        }

        $link = '<a href="'.$href.'">'.$anchor.'</a>';

        if (str_contains($description, $link)) {
            return;
        }

        $position = strpos($description, $anchor);

        if ($position === false) {
            return;
        }

        // Do not nest a new anchor inside one that already wraps this phrase.
        $before = substr($description, 0, $position);
        $lastOpen = strrpos($before, '<a ');
        $lastClose = strrpos($before, '</a>');

        if ($lastOpen !== false && ($lastClose === false || $lastOpen > $lastClose)) {
            return;
        }

        $description = substr_replace($description, $link, $position, strlen($anchor));

        DB::table('pages')
            ->where('link', $pageLink)
            ->update(['description' => $description]);
    }
};
