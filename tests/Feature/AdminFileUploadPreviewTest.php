<?php

use App\Filament\Admin\Resources\BlogResource\Pages\EditBlog;
use App\Models\Admin;
use App\Models\Blog;
use App\Support\StoredFileUrl;
use Filament\Forms\Components\FileUpload;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

    $this->admin = Admin::create([
        'firstname' => 'Test',
        'lastname' => 'Admin',
        'email' => 'admin@test.com',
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

    $this->actingAs($this->admin, 'admin');
});

test('stored file urls survive file names that contain spaces', function () {
    Storage::fake('public_direct');
    Storage::disk('public_direct')->put('uploads/blog/File With Space.jpg', 'bytes');

    $uploadedFile = StoredFileUrl::resolve(
        FileUpload::make('image')->disk('public_direct')->directory('uploads/blog'),
        'uploads/blog/File With Space.jpg',
        null,
    );

    expect($uploadedFile)
        ->not->toBeNull()
        ->and($uploadedFile['name'])->toBe('File With Space.jpg')
        ->and($uploadedFile['url'])
        ->toBeString()
        ->toContain('File%20With%20Space.jpg');
});

test('blog edit page hands FilePond a preview url for an image whose file name contains spaces', function () {
    Storage::fake('public_direct');
    Storage::disk('public_direct')->put('uploads/blog/File With Space.jpg', 'bytes');

    $blog = Blog::create([
        'name' => 'Spaced Image Post',
        'link' => 'blog/spaced-image-post',
        'description' => 'Body',
        'image' => 'uploads/blog/File With Space.jpg',
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
        'published' => now(),
    ]);

    $upload = Livewire::test(EditBlog::class, ['record' => $blog->id])
        ->instance()
        ->getSchemaComponent('form.image');

    $files = $upload->getUploadedFiles();

    expect($files)
        ->not->toBeEmpty();

    $first = reset($files);

    expect($first)
        ->toBeArray()
        ->and($first['url'])
        ->toBeString()
        ->toContain('File%20With%20Space.jpg');
});
