<?php

use App\Models\Slider;
use App\Support\SquareImage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

const NON_SQUARE_JPEG_BASE64 = '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAYEBQYFBAYGBQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhsjHBYWICwgIyYnKSopGR8tMC0oMCUoKSj/2wBDAQcHBwoIChMKChMoGhYaKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCj/wAARCAAoADwDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwDiqKKK8A/WwooooAKKKKACiiigAooooAKKKKACiiigAooooAKKKKACiiigAooooAKKKKAP/9k=';

beforeEach(function () {
    $this->fixtureDirectory = public_path('uploads/testing');
    File::ensureDirectoryExists($this->fixtureDirectory);
});

afterEach(function () {
    File::deleteDirectory(public_path('uploads/testing'));
});

function createNonSquareFixture(string $relativePath): string
{
    $absolutePath = public_path($relativePath);
    File::ensureDirectoryExists(dirname($absolutePath));
    file_put_contents($absolutePath, base64_decode(NON_SQUARE_JPEG_BASE64));

    return $absolutePath;
}

test('logos, icons, social badges and payment marks are excluded', function () {
    $squareImage = app(SquareImage::class);

    expect($squareImage->isExcluded('assets/images/logo.png'))->toBeTrue()
        ->and($squareImage->isExcluded('assets/images/facebook.png'))->toBeTrue()
        ->and($squareImage->isExcluded('assets/images/insta.png'))->toBeTrue()
        ->and($squareImage->isExcluded('assets/images/check.jpg'))->toBeTrue()
        ->and($squareImage->isExcluded('assets/images/icons/arrow.svg'))->toBeTrue()
        ->and($squareImage->isExcluded('uploads/blog/jmor-update.jpg'))->toBeFalse();
});

test('square() leaves an image unchanged because destructive processing is disabled', function () {
    $squareImage = app(SquareImage::class);
    $path = createNonSquareFixture('uploads/testing/non-square.jpg');
    $originalHash = hash_file('sha256', $path);
    $originalSize = getimagesize($path);

    expect($squareImage->hasBackend())->toBeFalse()
        ->and($squareImage->isSquare($path))->toBeFalse()
        ->and($squareImage->square($path))->toBeFalse()
        ->and($squareImage->square($path, force: true))->toBeFalse()
        ->and(hash_file('sha256', $path))->toBe($originalHash)
        ->and(getimagesize($path))->toBe($originalSize);
});

test('remote urls and excluded public paths are ignored', function () {
    $squareImage = app(SquareImage::class);

    expect($squareImage->squarePublicPath('https://example.com/photo.jpg'))->toBeFalse()
        ->and($squareImage->squarePublicPath('assets/images/logo.png'))->toBeFalse();
});

test('saving a content model leaves its uploaded image unchanged', function () {
    $squareImage = app(SquareImage::class);
    $path = createNonSquareFixture('uploads/testing/slider.jpg');
    $originalHash = hash_file('sha256', $path);

    Slider::create([
        'slider_name' => 'Test slide',
        'slider_desc' => 'Test description',
        'slider_image' => 'uploads/testing/slider.jpg',
        'slider_link' => '/test',
        'priority' => 1,
    ]);

    expect(hash_file('sha256', $path))->toBe($originalHash)
        ->and($squareImage->isSquare($path))->toBeFalse();
});

test('the images:square command is disabled and leaves files unchanged', function () {
    $squareImage = app(SquareImage::class);
    $path = createNonSquareFixture('uploads/testing/commanded.jpg');
    $originalHash = hash_file('sha256', $path);

    expect(Artisan::call('images:square', ['--path' => ['uploads/testing']]))->toBe(0)
        ->and(Artisan::output())->toContain('disabled')
        ->and(hash_file('sha256', $path))->toBe($originalHash)
        ->and($squareImage->isSquare($path))->toBeFalse();

    expect(Artisan::call('images:square', ['--path' => ['uploads/testing']]))->toBe(0)
        ->and(Artisan::output())->toContain('disabled')
        ->and(hash_file('sha256', $path))->toBe($originalHash);
});
