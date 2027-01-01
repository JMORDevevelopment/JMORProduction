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

test('saving a content model does not change the image file', function () {
    $path = createNonSquareFixture('uploads/testing/slider.jpg');
    $checksum = md5_file($path);
    $size = getimagesize($path);

    Slider::create([
        'slider_name' => 'Test slide',
        'slider_desc' => 'Test description',
        'slider_image' => 'uploads/testing/slider.jpg',
        'slider_link' => '/test',
        'priority' => 1,
    ])->update(['slider_name' => 'Renamed slide']);

    expect(md5_file($path))->toBe($checksum)
        ->and(getimagesize($path))->toBe($size);
});

test('the images:square command refuses to change files', function () {
    $path = createNonSquareFixture('uploads/testing/commanded.jpg');
    $checksum = md5_file($path);

    expect(Artisan::call('images:square', ['--path' => ['uploads/testing']]))->not->toBe(0)
        ->and(Artisan::output())->toContain('disabled')
        ->and(md5_file($path))->toBe($checksum);

    expect(Artisan::call('images:square', ['--path' => ['uploads/testing'], '--force' => true]))->not->toBe(0)
        ->and(md5_file($path))->toBe($checksum);

    expect(Artisan::call('images:square', ['--path' => ['uploads/testing'], '--dry-run' => true]))->toBe(0)
        ->and(md5_file($path))->toBe($checksum);
});

test('remote urls and excluded public paths are ignored', function () {
    $squareImage = app(SquareImage::class);

    expect($squareImage->squarePublicPath('https://example.com/photo.jpg'))->toBeFalse()
        ->and($squareImage->squarePublicPath('assets/images/logo.png'))->toBeFalse();
});
