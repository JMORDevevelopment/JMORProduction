<?php

namespace App\Support;

use Imagick;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Center-crops public content images and resizes them to a square canvas.
 *
 * The processor tries every available backend in order so the same code
 * works locally, in CI and on production regardless of which PHP image
 * extension or CLI binary is installed (GD, Imagick, ffmpeg or Pillow).
 */
final class SquareImage
{
    public const SIZE = 1080;

    /**
     * File name fragments for assets that are intentionally not content
     * images: logos, icons, social badges and payment marks.
     *
     * @var array<int, string>
     */
    private const EXCLUDED_PATTERNS = [
        'logo',
        'facebook.',
        'twitter.',
        'youtube.',
        'linkedin.',
        'social.',
        'insta.',
        'instagram.',
        'amex.',
        'visa.',
        'mastercard.',
        'discover.',
        'paypal.',
        'check.jpg',
    ];

    public function isExcluded(string $path): bool
    {
        $basename = basename(strtolower($path));

        if (str_ends_with($basename, '.svg')) {
            return true;
        }

        foreach (self::EXCLUDED_PATTERNS as $pattern) {
            if (str_contains($basename, $pattern)) {
                return true;
            }
        }

        return false;
    }

    public function isSquare(string $absolutePath): bool
    {
        $size = @getimagesize($absolutePath);

        return is_array($size) && $size[0] === self::SIZE && $size[1] === self::SIZE;
    }

    public function hasBackend(): bool
    {
        return function_exists('imagecreatetruecolor')
            || class_exists(Imagick::class)
            || $this->findBinary('ffmpeg') !== null
            || $this->findBinary('python3') !== null;
    }

    public function squarePublicPath(string $relativePath, bool $force = false): bool
    {
        $relativePath = ltrim(trim($relativePath), '/');

        if ($relativePath === '' || preg_match('#^(https?:)?//#i', $relativePath) === 1) {
            return false;
        }

        return $this->square(public_path($relativePath), $force);
    }

    public function square(string $absolutePath, bool $force = false): bool
    {
        if (! is_file($absolutePath) || $this->isExcluded($absolutePath)) {
            return false;
        }

        if (! $force && $this->isSquare($absolutePath)) {
            return false;
        }

        if ($this->squareWithGd($absolutePath)) {
            return true;
        }

        if ($this->squareWithImagick($absolutePath)) {
            return true;
        }

        if ($this->squareWithFfmpeg($absolutePath)) {
            return true;
        }

        return $this->squareWithPillow($absolutePath);
    }

    private function squareWithGd(string $path): bool
    {
        if (! function_exists('imagecreatetruecolor')) {
            return false;
        }

        $info = @getimagesize($path);

        if (! is_array($info)) {
            return false;
        }

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };

        if ($source === false) {
            return false;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $canvas = imagecreatetruecolor(self::SIZE, self::SIZE);

        if ($info[2] === IMAGETYPE_PNG) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, self::SIZE, self::SIZE, $transparent);
        }

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            intdiv($width - $side, 2),
            intdiv($height - $side, 2),
            self::SIZE,
            self::SIZE,
            $side,
            $side,
        );

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $target = $this->temporaryPath($extension);
        $saved = match (true) {
            in_array($extension, ['jpg', 'jpeg', 'jfif'], true) => imagejpeg($canvas, $target, 88),
            $extension === 'png' => imagepng($canvas, $target, 6),
            $extension === 'gif' => imagegif($canvas, $target),
            $extension === 'webp' && function_exists('imagewebp') => imagewebp($canvas, $target, 88),
            default => imagejpeg($canvas, $target, 88),
        };

        imagedestroy($source);
        imagedestroy($canvas);

        if (! $saved) {
            @unlink($target);

            return false;
        }

        return $this->replaceFile($target, $path);
    }

    private function squareWithImagick(string $path): bool
    {
        if (! class_exists(Imagick::class)) {
            return false;
        }

        try {
            $image = new Imagick($path);
            $image->setImageOrientation(Imagick::ORIENTATION_TOPLEFT);
            $width = $image->getImageWidth();
            $height = $image->getImageHeight();
            $side = min($width, $height);
            $image->cropImage($side, $side, intdiv($width - $side, 2), intdiv($height - $side, 2));
            $image->resizeImage(self::SIZE, self::SIZE, Imagick::FILTER_LANCZOS, 1);
            $image->stripImage();

            $isPng = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'png';
            $target = $this->temporaryPath($isPng ? 'png' : 'jpg');
            $image->setImageFormat($isPng ? 'png' : 'jpeg');
            $image->writeImage($target);
            $image->clear();
            $image->destroy();

            return $this->replaceFile($target, $path);
        } catch (Throwable) {
            return false;
        }
    }

    private function squareWithFfmpeg(string $path): bool
    {
        $binary = $this->findBinary('ffmpeg');

        if ($binary === null) {
            return false;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $isPng = $extension === 'png';
        $target = $this->temporaryPath($isPng ? 'png' : 'jpg');

        $filter = sprintf(
            'scale=%1$d:%1$d:force_original_aspect_ratio=increase,crop=%1$d:%1$d',
            self::SIZE,
        );

        $command = [$binary, '-y', '-loglevel', 'error', '-i', $path, '-vf', $filter, '-frames:v', '1'];

        if (! $isPng) {
            $command[] = '-q:v';
            $command[] = '2';
        }

        $command[] = $target;

        try {
            $process = new Process($command);
            $process->setTimeout(120);
            $process->run();
        } catch (Throwable) {
            @unlink($target);

            return false;
        }

        if (! $process->isSuccessful() || ! is_file($target) || filesize($target) === 0) {
            @unlink($target);

            return false;
        }

        return $this->replaceFile($target, $path);
    }

    private function squareWithPillow(string $path): bool
    {
        $binary = $this->findBinary('python3');

        if ($binary === null) {
            return false;
        }

        $script = <<<'PY'
import os
import sys

from PIL import Image, ImageOps

path = sys.argv[1]
size = int(sys.argv[2])
extension = path.rsplit('.', 1)[-1].lower()
is_png = extension == 'png'
target = path + ('.square.png' if is_png else '.square.jpg')

with Image.open(path) as image:
    image = ImageOps.exif_transpose(image)
    width, height = image.size
    side = min(width, height)
    left = (width - side) // 2
    top = (height - side) // 2
    image = image.crop((left, top, left + side, top + side)).resize((size, size), Image.Resampling.LANCZOS)

    if is_png:
        if image.mode == 'P':
            image = image.convert('RGBA')
        image.save(target, format='PNG', optimize=True)
    else:
        if image.mode not in ('RGB', 'L'):
            image = image.convert('RGB')
        image.save(target, format='JPEG', quality=88, optimize=True, progressive=True)

os.replace(target, path)
PY;

        try {
            $process = new Process([$binary, '-c', $script, $path, (string) self::SIZE]);
            $process->setTimeout(120);
            $process->run();
        } catch (Throwable) {
            return false;
        }

        if (! $process->isSuccessful()) {
            @unlink($path.'.square.jpg');
            @unlink($path.'.square.png');

            return false;
        }

        return $this->isSquare($path);
    }

    private function temporaryPath(string $extension): string
    {
        $base = tempnam(sys_get_temp_dir(), 'square_image_');
        @unlink($base);

        return $base.'.'.$extension;
    }

    private function replaceFile(string $source, string $destination): bool
    {
        if (! @rename($source, $destination)) {
            if (! @copy($source, $destination)) {
                @unlink($source);

                return false;
            }

            @unlink($source);
        }

        return $this->isSquare($destination);
    }

    private function findBinary(string $name): ?string
    {
        if (! function_exists('proc_open')) {
            return null;
        }

        foreach ([$name, '/usr/bin/'.$name, '/usr/local/bin/'.$name] as $candidate) {
            if (str_starts_with($candidate, '/') && is_executable($candidate)) {
                return $candidate;
            }
        }

        try {
            $process = new Process(['which', $name]);
            $process->run();
        } catch (Throwable) {
            return null;
        }

        $path = trim($process->getOutput());

        return $process->isSuccessful() && $path !== '' && is_executable($path) ? $path : null;
    }
}
