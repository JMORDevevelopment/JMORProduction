<?php

use App\Models\Page;

const ABOUT_US_MIGRATION = '2026_12_06_180000_restore_about_us_page_content.php';
const PRINT_EXPAND_MIGRATION = '2026_12_06_180100_expand_print_management_solution_content.php';
const CONTEXTUAL_LINKS_MIGRATION = '2026_12_06_180200_fix_and_add_contextual_internal_links.php';

function runMigration(string $file): void
{
    $migration = include database_path('migrations/'.$file);
    $migration->up();
}

function upsertPage(array $attributes): void
{
    Page::updateOrCreate(['link' => $attributes['link']], array_merge([
        'name' => 'Fixture',
        'priority' => 0,
        'slider_status' => 0,
        'menu_location' => 0,
        'description' => '<p>Fixture body</p>',
        'image' => '',
        'form_id' => 0,
        'menu_status' => 0,
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
    ], $attributes));
}

test('the about us page replaces unauthorized third party copy with jmor content and keeps the feature image', function () {
    upsertPage([
        'link' => 'about-us',
        'name' => 'About us',
        'description' => '<p>Neighborhood Publications is a full-service document solutions print shop.</p>',
        'image' => '',
    ]);

    runMigration(ABOUT_US_MIGRATION);

    $page = Page::where('link', 'about-us')->first();

    expect($page->description)
        ->not->toContain('Neighborhood Publications')
        ->toContain('The JMOR Connection, Inc.')
        ->toContain('since 1993')
        ->and($page->image)->toBe('assets/images/pages/jmor-mission.jpg');

    $this->get(route('about-us'))
        ->assertSuccessful()
        ->assertDontSee('Neighborhood Publications')
        ->assertSee('The JMOR Connection, Inc.')
        ->assertSee('class="jm-frame page-feature-image', false)
        ->assertSee('src="'.asset('assets/images/pages/jmor-mission.jpg').'"', false)
        ->assertSee('href="/our-mission"', false)
        ->assertSee('href="/contact"', false);
});

test('the about us migration leaves already correct copy alone', function () {
    upsertPage([
        'link' => 'about-us',
        'name' => 'About us',
        'description' => '<p>Approved JMOR body copy</p>',
        'image' => 'assets/images/pages/custom.jpg',
    ]);

    runMigration(ABOUT_US_MIGRATION);

    $page = Page::where('link', 'about-us')->first();

    expect($page->description)->toBe('<p>Approved JMOR body copy</p>')
        ->and($page->image)->toBe('assets/images/pages/custom.jpg');
});

test('the print management page carries the full article and keeps acceptance phrases', function () {
    upsertPage([
        'link' => 'print-management-solution',
        'name' => 'Print Management Solution',
        'description' => '<p>Most print management solutions charge a monthly fee per printer. Our solution is different: it&rsquo;s locally hosted, requires a one-time payment.</p><ul><li>Printing quotas</li></ul>',
    ]);

    runMigration(PRINT_EXPAND_MIGRATION);

    $description = Page::where('link', 'print-management-solution')->value('description');

    expect($description)
        ->toContain('locally hosted, requires a one-time payment')
        ->toContain('Printing quotas')
        ->toContain('Uncover Savings with Smart Print Management Solutions')
        ->toContain('SLED Pricing')
        ->toContain('href="/our-mission"')
        ->toContain('href="/why-choose-jmor"')
        ->not->toContain('../../../');

    $this->get('/print-management-solution')
        ->assertSuccessful()
        ->assertSee('Print Management Solution')
        ->assertSee('locally hosted, requires a one-time payment')
        ->assertSee('Printing quotas')
        ->assertSee('SLED Pricing')
        ->assertDontSee('Coming Soon');
});

test('the print management expansion is idempotent', function () {
    upsertPage([
        'link' => 'print-management-solution',
        'name' => 'Print Management Solution',
        'description' => '<p>Short intro locally hosted, requires a one-time payment Printing quotas</p>',
    ]);

    runMigration(PRINT_EXPAND_MIGRATION);
    $first = Page::where('link', 'print-management-solution')->value('description');
    runMigration(PRINT_EXPAND_MIGRATION);
    $second = Page::where('link', 'print-management-solution')->value('description');

    expect($second)->toBe($first);
});

test('broken and relative internal links are retargeted to live beta destinations', function () {
    upsertPage([
        'link' => 'why-choose-jmor',
        'description' => '<p>running, maintaining and fixing your <a href="/it-tech-support-services-in-nj">computers and networking systems</a></p>',
    ]);
    upsertPage([
        'link' => 'custom-built-solutions',
        'description' => '<p>access to a <a href="/it-tech-support-services-in-nj">full line of products and services</a></p>',
    ]);
    upsertPage([
        'link' => 'technology-guides-it-resources-the-jmor-connection-inc',
        'description' => '<p><a href="../../blog">Weekly Blog</a> <a href="../../our-mission">Mission</a> <a href="../../why-choose-jmor">Why</a></p>',
    ]);

    runMigration(CONTEXTUAL_LINKS_MIGRATION);

    expect(Page::where('link', 'why-choose-jmor')->value('description'))
        ->toContain('href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection"')
        ->not->toContain('/it-tech-support-services-in-nj');

    expect(Page::where('link', 'custom-built-solutions')->value('description'))
        ->toContain('href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection"')
        ->not->toContain('/it-tech-support-services-in-nj');

    $guides = Page::where('link', 'technology-guides-it-resources-the-jmor-connection-inc')->value('description');

    expect($guides)
        ->toContain('href="/blog"')
        ->toContain('href="/our-mission"')
        ->toContain('href="/why-choose-jmor"')
        ->not->toContain('../../');
});

test('substantive pages gain useful contextual internal links', function () {
    upsertPage([
        'link' => 'our-mission',
        'description' => '<p>provide <strong>exceptional, reliable technology solutions</strong>. Focus on <strong>proactive monitoring</strong> to prevent downtime and <strong>cybersecurity threats</strong>.</p>',
    ]);
    upsertPage([
        'link' => 'network-cyber-security-internet-safety',
        'description' => '<ul><li>Firewalls that not only scan packets</li><li>Antivirus and Spyware Scanning and Removal</li><li>Disaster Planning and Recovery Procedures</li></ul>',
    ]);
    upsertPage([
        'link' => 'antivirus-malware-ransomware-vunerability-endpoint-management-solutions',
        'description' => '<p>Many people purchase off-the-shelf antivirus solutions and find computers slow.</p>',
    ]);
    upsertPage([
        'link' => 'hardware-firewalls-and-utm-devices',
        'description' => '<ul><li>Firewalls that protect your internal network not just the outside network</li></ul>',
    ]);
    upsertPage([
        'link' => 'remote-employee-engagement-solutions',
        'description' => '<ul><li>Hosted Phone Systems where you can make calls</li></ul>',
    ]);
    upsertPage([
        'link' => 'it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection',
        'description' => '<h4><strong>PC Maintenance and Support</strong></h4><p>Routine care.</p>',
    ]);

    runMigration(CONTEXTUAL_LINKS_MIGRATION);

    expect(Page::where('link', 'our-mission')->value('description'))
        ->toContain('<a href="/solutions">exceptional, reliable technology solutions</a>')
        ->toContain('<a href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection">proactive monitoring</a>')
        ->toContain('<a href="/antivirus-malware-ransomware-vunerability-endpoint-management-solutions">cybersecurity threats</a>');

    expect(Page::where('link', 'network-cyber-security-internet-safety')->value('description'))
        ->toContain('<a href="/hardware-firewalls-and-utm-devices">Firewalls that not only scan</a>')
        ->toContain('<a href="/antivirus-malware-ransomware-vunerability-endpoint-management-solutions">Antivirus and Spyware Scanning and Removal</a>')
        ->toContain('<a href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection">Disaster Planning and Recovery Procedures</a>');

    expect(Page::where('link', 'antivirus-malware-ransomware-vunerability-endpoint-management-solutions')->value('description'))
        ->toContain('<a href="/network-cyber-security-internet-safety">antivirus solutions</a>');

    expect(Page::where('link', 'hardware-firewalls-and-utm-devices')->value('description'))
        ->toContain('<a href="/network-cyber-security-internet-safety">Firewalls that protect your internal network</a>');

    expect(Page::where('link', 'remote-employee-engagement-solutions')->value('description'))
        ->toContain('<a href="/solutions">Hosted Phone Systems</a>');

    expect(Page::where('link', 'it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection')->value('description'))
        ->toContain('<a href="/we-serve">PC Maintenance and Support</a>');
});

test('the contextual links migration does not double wrap existing anchors', function () {
    upsertPage([
        'link' => 'our-mission',
        'description' => '<p><strong><a href="/solutions">exceptional, reliable technology solutions</a></strong></p>',
    ]);

    runMigration(CONTEXTUAL_LINKS_MIGRATION);

    $description = Page::where('link', 'our-mission')->value('description');

    expect(substr_count($description, '<a href="/solutions">'))->toBe(1);
});

test('the linktree entry point permanently redirects to the jmor linktree profile', function () {
    $this->get('/linktree')
        ->assertStatus(301)
        ->assertRedirect('https://linktr.ee/johncmorleyserialentrepreneur');
});
