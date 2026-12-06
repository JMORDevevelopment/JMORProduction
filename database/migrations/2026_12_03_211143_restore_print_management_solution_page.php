<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Testing report issue 014: /print-management-solution permanently redirected
 * to the home page. The original CMS page (pre-rename backup) and the Solutions
 * menu entry both target that slug; restore the page body and menu link so the
 * destination serves Print Management content.
 */
return new class extends Migration
{
    private const LINK = 'print-management-solution';

    private const NAME = 'Print Management Solution';

    private const META_TITLE = 'Print  & Control Management Solutions for Schools & Business ';

    private const META_KEYWORDS = 'Print, Control, Management, Solutions, Schools, Buisness, cost,savings';

    private const META_DESCRIPTION = 'We allow schools and other business to get control back over their printing operations as well as the ability to regulate and save costs.  ';

    private const DESCRIPTION = <<<'HTML'
<p>Most print management solutions charge a monthly fee per printer, and some even charge per user. These solutions are typically web-based and not hosted locally in your environment. Our solution is different: it&rsquo;s locally hosted, requires a one-time payment, and supports an unlimited number of printers and users. It continues running even if you change servers, and you can always upgrade at a fraction of the price to receive support and the latest updates.</p>
<p>Our solution is designed with four key areas in mind: flexibility, control, reporting, and reducing waste. It also includes many other features you will love.</p>
<p>Did you know that 1-3% of gross annual revenue is typically spent on printing and managing print resources?</p>
<p>With our solution, you can set up budgets per user, create detailed profiles for every printer type, and much more. There is even a payment portal for users to top up their accounts.</p>
<p>Additional features include:</p>
<ul>
<li>Printing quotas</li>
<li>Printing budgets</li>
<li>A MySQL database for robust data processing</li>
</ul>
<p>Contact us today for a free demo of our solution. If you decide to keep it, we will provide a quote and license it to you. You only pay for our installation if it meets your needs, otherwise, you owe us nothing!</p>
HTML;

    public function up(): void
    {
        if (! Schema::hasTable('pages') || ! Schema::hasTable('menu')) {
            return;
        }

        $pageId = DB::table('pages')->where('link', self::LINK)->value('id');

        if ($pageId === null) {
            $pageId = DB::table('pages')->insertGetId([
                'link' => self::LINK,
                'name' => self::NAME,
                'priority' => 6,
                'slider_status' => 0,
                'menu_location' => 4,
                'description' => self::DESCRIPTION,
                'image' => '',
                'form_id' => 0,
                'meta_title' => self::META_TITLE,
                'meta_keywords' => self::META_KEYWORDS,
                'meta_description' => self::META_DESCRIPTION,
                'menu_status' => 1,
            ]);
        } elseif (trim((string) DB::table('pages')->where('id', $pageId)->value('description')) === '') {
            DB::table('pages')->where('id', $pageId)->update([
                'description' => self::DESCRIPTION,
                'name' => self::NAME,
                'meta_title' => self::META_TITLE,
                'meta_keywords' => self::META_KEYWORDS,
                'meta_description' => self::META_DESCRIPTION,
            ]);
        }

        $menuExists = DB::table('menu')
            ->where('url', self::LINK)
            ->orWhere(function ($query) use ($pageId) {
                $query->where('page_id', $pageId)->where('parent_id', 4);
            })
            ->exists();

        if (! $menuExists) {
            DB::table('menu')->insert([
                'parent_id' => 4,
                'title' => self::NAME,
                'url' => self::LINK,
                'position' => 8,
                'group_id' => 1,
                'menu_type' => 'Pages',
                'page_id' => $pageId,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('menu')
            ->where('url', self::LINK)
            ->where('title', self::NAME)
            ->delete();

        DB::table('pages')
            ->where('link', self::LINK)
            ->where('name', self::NAME)
            ->delete();
    }
};
