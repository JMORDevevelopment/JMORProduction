<?php

use App\Filament\Admin\Resources\BlogResource\Pages\EditBlog;
use App\Filament\Admin\Resources\BlogResource\Pages\ListBlogs;
use App\Models\Admin;
use App\Models\Blog;
use App\Models\Testimonial;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function scheduledBlog(string $link, string $title, string $publishedUtc): Blog
{
    return Blog::create([
        'name' => $title,
        'link' => 'blog/'.$link,
        'description' => 'Scheduled content',
        'image' => '',
        'published' => $publishedUtc,
        'meta_title' => '',
        'meta_description' => '',
        'meta_keywords' => '',
    ]);
}

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

    $this->admin = Admin::create([
        'firstname' => 'Test',
        'lastname' => 'Admin',
        'email' => 'sched-admin@test.com',
        'password' => bcrypt('password'),
        'status' => 1,
        'role' => 1,
        'image' => '',
        'last_login' => now(),
        'date_register' => now(),
    ]);
    $this->admin->forceFill([
        'two_factor_secret' => encrypt('test-two-factor-secret'),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $this->admin->setTwoFactorChallengePassed();
});

afterEach(function () {
    Carbon::setTestNow();
});

test('a winter 6:00 PM New Jersey post is hidden just before and visible just after', function () {
    // 6:00 PM EST on 2026-12-23 is 23:00 UTC.
    scheduledBlog('winter-post', 'Winter Scheduled Post', '2026-12-23 23:00:00');

    Carbon::setTestNow(Carbon::parse('2026-12-23 22:59:00', 'UTC'));

    $this->get(route('blog'))->assertSuccessful()->assertDontSee('Winter Scheduled Post');
    $this->get(route('blog.detail', 'winter-post'))->assertNotFound();

    Carbon::setTestNow(Carbon::parse('2026-12-23 23:01:00', 'UTC'));

    $this->get(route('blog'))->assertSuccessful()->assertSee('Winter Scheduled Post');
    $this->get(route('blog.detail', 'winter-post'))->assertSuccessful();
});

test('a summer 6:00 PM New Jersey post is hidden just before and visible just after', function () {
    // 6:00 PM EDT on 2027-07-15 is 22:00 UTC.
    scheduledBlog('summer-post', 'Summer Scheduled Post', '2027-07-15 22:00:00');

    Carbon::setTestNow(Carbon::parse('2027-07-15 21:59:00', 'UTC'));

    $this->get(route('blog'))->assertSuccessful()->assertDontSee('Summer Scheduled Post');
    $this->get(route('blog.detail', 'summer-post'))->assertNotFound();

    Carbon::setTestNow(Carbon::parse('2027-07-15 22:01:00', 'UTC'));

    $this->get(route('blog'))->assertSuccessful()->assertSee('Summer Scheduled Post');
    $this->get(route('blog.detail', 'summer-post'))->assertSuccessful();
});

test('a future testimonial is hidden from the public page', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-01 12:00:00', 'UTC'));

    Testimonial::create([
        'customer_id' => null,
        'display_name' => 'Future Customer',
        'service_used' => 'Managed IT',
        'message' => 'Scheduled testimonial text.',
        'status' => 1,
        'consent_to_publish' => true,
        'verified_at' => now(),
        'published' => '2026-12-23 23:00:00',
    ]);

    $this->get(route('testimonials'))->assertSuccessful()->assertDontSee('Future Customer');

    Carbon::setTestNow(Carbon::parse('2026-12-24 00:00:00', 'UTC'));

    $this->get(route('testimonials'))->assertSuccessful()->assertSee('Future Customer');
});

test('the admin list shows scheduled posts and the picker shows New Jersey time', function () {
    $blog = scheduledBlog('admin-view', 'Admin Sees Scheduled', '2026-12-23 23:00:00');

    $this->actingAs($this->admin, 'admin');

    Livewire::test(ListBlogs::class)
        ->assertCanSeeTableRecords([$blog]);

    Livewire::test(EditBlog::class, ['record' => $blog->getKey()])
        ->assertSet('data.published', '2026-12-23 18:00:00');
});

test('saving through the admin picker stores UTC and editing keeps the publish date', function () {
    $blog = scheduledBlog('picker-save', 'Picker Save', '2026-12-23 23:00:00');

    $this->actingAs($this->admin, 'admin');

    Livewire::test(EditBlog::class, ['record' => $blog->getKey()])
        ->set('data.name', 'Picker Save Again')
        ->set('data.published', '2026-12-24 18:00:00')
        ->call('save')
        ->assertHasNoFormErrors();

    expect(DB::table('blog')->where('id', $blog->getKey())->value('published'))
        ->toBe('2026-12-24 23:00:00');

    // An edit that does not touch the date must leave it unchanged.
    $blog->refresh()->update(['name' => 'Edited Without Date']);
    expect(DB::table('blog')->where('id', $blog->getKey())->value('published'))
        ->toBe('2026-12-24 23:00:00');
});

test('the app sets published when a new content row has no date', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-20 15:00:00', 'UTC'));

    $blog = Blog::create([
        'name' => 'No Date Given',
        'link' => 'blog/no-date-given',
        'description' => 'x',
        'image' => '',
        'meta_title' => '',
        'meta_description' => '',
        'meta_keywords' => '',
    ]);

    expect(DB::table('blog')->where('id', $blog->getKey())->value('published'))
        ->toBe('2026-12-20 15:00:00');
});

test('published columns have no ON UPDATE and no database default', function () {
    foreach (['blog', 'news', 'events', 'testimony_form', 'transaction'] as $table) {
        $column = DB::selectOne('SHOW COLUMNS FROM `'.$table.'` WHERE Field = ?', ['published']);

        expect(strtolower((string) $column->Extra))->not->toContain('on update')
            ->and(strtolower((string) $column->Extra))->not->toContain('default_generated')
            ->and($column->Default)->toBeNull();
    }
});
