<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Testing report issues 012 and 040:
 * - Retarget broken /it-tech-support-services-in-nj links (page does not exist).
 * - Normalize ../../ content links on technology guides to root-relative paths.
 * - Add genuinely useful internal links on substantive pages that had none.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        $retargets = [
            ['why-choose-jmor', 'href="/it-tech-support-services-in-nj"', 'href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection"'],
            ['custom-built-solutions', 'href="/it-tech-support-services-in-nj"', 'href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection"'],
            ['technology-guides-it-resources-the-jmor-connection-inc', 'href="../../blog"', 'href="/blog"'],
            ['technology-guides-it-resources-the-jmor-connection-inc', 'href="../../our-mission"', 'href="/our-mission"'],
            ['technology-guides-it-resources-the-jmor-connection-inc', 'href="../../why-choose-jmor"', 'href="/why-choose-jmor"'],
        ];

        foreach ($retargets as [$pageLink, $from, $to]) {
            $this->replaceOnPage($pageLink, $from, $to);
        }

        $inserts = [
            ['our-mission', '<strong>exceptional, reliable technology solutions</strong>', '<strong><a href="/solutions">exceptional, reliable technology solutions</a></strong>'],
            ['our-mission', '<strong>cybersecurity threats</strong>', '<strong><a href="/antivirus-malware-ransomware-vunerability-endpoint-management-solutions">cybersecurity threats</a></strong>'],
            ['our-mission', '<strong>proactive monitoring</strong>', '<strong><a href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection">proactive monitoring</a></strong>'],
            ['network-cyber-security-internet-safety', 'Firewalls that not only scan', '<a href="/hardware-firewalls-and-utm-devices">Firewalls that not only scan</a>'],
            ['network-cyber-security-internet-safety', 'Antivirus and Spyware Scanning and Removal', '<a href="/antivirus-malware-ransomware-vunerability-endpoint-management-solutions">Antivirus and Spyware Scanning and Removal</a>'],
            ['network-cyber-security-internet-safety', 'Disaster Planning and Recovery Procedures', '<a href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection">Disaster Planning and Recovery Procedures</a>'],
            ['antivirus-malware-ransomware-vunerability-endpoint-management-solutions', 'off-the-shelf antivirus solutions', 'off-the-shelf <a href="/network-cyber-security-internet-safety">antivirus solutions</a>'],
            ['hardware-firewalls-and-utm-devices', 'Firewalls that protect your internal network', '<a href="/network-cyber-security-internet-safety">Firewalls that protect your internal network</a>'],
            ['remote-employee-engagement-solutions', 'Hosted Phone Systems', '<a href="/solutions">Hosted Phone Systems</a>'],
            ['it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection', '<h4><strong>PC Maintenance and Support</strong></h4>', '<h4><strong><a href="/we-serve">PC Maintenance and Support</a></strong></h4>'],
        ];

        foreach ($inserts as [$pageLink, $from, $to]) {
            $this->replaceOnPage($pageLink, $from, $to);
        }
    }

    public function down(): void
    {
        // Link corrections and additions are intentionally not reversible.
    }

    private function replaceOnPage(string $pageLink, string $from, string $to): void
    {
        $description = DB::table('pages')
            ->where('link', $pageLink)
            ->value('description');

        if ($description === null || ! str_contains($description, $from)) {
            return;
        }

        // Skip when the anchor text is already inside an <a> tag for this target.
        if (str_contains($description, $to)) {
            return;
        }

        DB::statement(
            'UPDATE pages SET description = REPLACE(description, :from, :to) WHERE link = :link AND description LIKE :pattern',
            [
                'from' => $from,
                'to' => $to,
                'link' => $pageLink,
                'pattern' => '%'.str_replace(['%', '_'], ['\\%', '\\_'], $from).'%',
            ]
        );
    }
};
