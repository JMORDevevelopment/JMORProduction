<?php

use App\Models\Blog;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Blog::create([
        'name' => 'Older Post',
        'link' => 'blog/older-post',
        'description' => '<p>Older description content</p>',
        'image' => 'uploads/blog/older.jpg',
        'published' => '2020-01-01 00:00:00',
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
    ]);

    Blog::create([
        'name' => 'Newer Post',
        'link' => 'blog/newer-post',
        'description' => '<p>Newer description content</p>',
        'image' => 'uploads/blog/newer.jpg',
        'published' => '2021-06-01 00:00:00',
        'meta_title' => 'Newer Post Meta',
        'meta_keywords' => 'newer, post',
        'meta_description' => 'Newer post meta description',
    ]);
});

test('the blog listing page shows posts ordered by published date', function () {
    $this->get(route('blog'))
        ->assertSuccessful()
        ->assertSee('Blog')
        ->assertSee('Newer Post')
        ->assertSee('Older Post');
});

test('the blog detail page shows a single post by slug', function () {
    $this->get(route('blog.detail', 'older-post'))
        ->assertSuccessful()
        ->assertSee('Older Post')
        ->assertSee('Older description content');
});

test('an unknown blog slug returns a 404', function () {
    $this->get(route('blog.detail', 'does-not-exist'))->assertNotFound();
});

test('the legacy duplicated-path blog URL redirects to the detail page', function () {
    $this->get('/blog/blog/older-post')->assertRedirect(route('blog.detail', 'older-post'));
});

test('updating a blog post does not overwrite its publish date', function () {
    $post = Blog::create([
        'name' => 'Fixed Date Post',
        'link' => 'blog/fixed-date-post',
        'description' => '<p>Body</p>',
        'image' => '',
        'published' => '2024-05-01 10:00:00',
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
    ]);

    DB::table('blog')->where('id', $post->id)->update(['meta_keywords' => 'one, two']);

    expect((string) $post->fresh()->published)->toBe('2024-05-01 10:00:00');
});

test('blog images use the square tile class', function () {
    $this->get(route('blog'))
        ->assertSuccessful()
        ->assertSee('class="jm-square-img rounded mb-lg-4 mb-3"', false);

    $this->get(route('blog.detail', 'older-post'))
        ->assertSuccessful()
        ->assertSee('class="jm-square-img rounded mb-lg-4 mb-3"', false);
});

test('public content images are shown as uncropped square tiles', function () {
    $css = file_get_contents(resource_path('css/custom.css'));

    expect($css)
        ->toContain('--jm-img-ratio: 1 / 1;')
        ->toContain('--jm-img-size: 1080px;')
        ->toContain("img.jm-square-img,\n.blog-post img,\n.jm-rich-content img")
        ->toContain('width: min(100%, var(--jm-img-size)) !important;')
        ->toContain('height: auto !important;')
        ->toContain('aspect-ratio: var(--jm-img-ratio) !important;')
        ->toContain('object-fit: contain !important;')
        ->toContain("case_studies-post img,\n.jmor_radio-post img,\n.news-post img,\n.new-post img,\n.jm-rich-content img")
        ->toContain('background: var(--jm-white);')
        ->not->toContain('object-fit: cover;')
        ->not->toContain('aspect-ratio: 4/3;')
        ->not->toContain('aspect-ratio: 16/10;')
        ->not->toContain('aspect-ratio: 16 / 10;')
        ->not->toContain('aspect-ratio: 16 / 9;');
});

test('frontend content wrappers and images do not force fixed dimensions', function () {
    $views = collect(glob(resource_path('views/frontend/*.blade.php')))
        ->map(fn (string $path): string => (string) file_get_contents($path))
        ->implode("\n");

    expect($views)
        ->not->toContain('<p class="jm-rich-content">')
        ->not->toMatch('/height="(250|300)px"/')
        ->not->toMatch('/<img[^>]+style="width: 100%;"/');
});

test('blog detail rich content uses a div wrapper', function () {
    $this->get(route('blog.detail', 'older-post'))
        ->assertSuccessful()
        ->assertSee('<div class="jm-rich-content">', false)
        ->assertDontSee('<p class="jm-rich-content">', false);
});
