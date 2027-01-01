<?php

namespace App\Console\Commands;

use App\Support\SquareImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use SplFileInfo;

class SquareImages extends Command
{
    protected $signature = 'images:square
        {--path=* : Limit to specific public-relative files or directories}
        {--dry-run : List the images that would be converted without touching files}
        {--force : Re-encode images that are already 1080x1080}';

    protected $description = 'Center-crop and resize public content images to 1080x1080';

    /**
     * Public content tables and the column storing their image path.
     *
     * @var array<string, string>
     */
    private const IMAGE_COLUMNS = [
        'blog' => 'image',
        'brand_guidelines' => 'image',
        'case_studies' => 'image',
        'category_radio_show' => 'image',
        'events' => 'image',
        'gift_card' => 'image',
        'media_resouces' => 'image',
        'news' => 'image',
        'packages' => 'image',
        'pages' => 'image',
        'press_releases' => 'image',
        'radio_show' => 'image',
        'random_acts' => 'image',
        'random_acts_of_kindness' => 'image',
        'recommended' => 'image',
        'service' => 'image',
        'slider' => 'slider_image',
    ];

    /**
     * Directories scanned for `asset()` image references.
     *
     * @var array<int, string>
     */
    private const VIEW_DIRECTORIES = [
        'resources/views/frontend',
        'resources/views/components',
        'resources/views/partials',
    ];

    /**
     * Individual view files scanned for `asset()` image references.
     *
     * @var array<int, string>
     */
    private const VIEW_FILES = [
        'resources/views/layouts/app.blade.php',
    ];

    public function handle(SquareImage $squareImage): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        // The command must never change or overwrite image files again. It
        // is kept only for the read-only `--dry-run` listing.
        if (! $dryRun) {
            $this->error('images:square is disabled and cannot change files. Use --dry-run to list images only.');

            return self::FAILURE;
        }

        $converted = 0;
        $alreadySquare = 0;
        $excluded = 0;
        $missing = 0;
        $failed = 0;

        $optionPaths = (array) $this->option('path');
        $paths = $optionPaths !== [] ? $this->collectOptionPaths($optionPaths) : $this->collectPaths();

        foreach ($paths as $relativePath) {
            if (preg_match('#^(https?:)?//#i', $relativePath) === 1) {
                continue;
            }

            if ($squareImage->isExcluded($relativePath)) {
                $excluded++;

                continue;
            }

            $absolutePath = public_path($relativePath);

            if (! is_file($absolutePath)) {
                $missing++;
                $this->warn("Missing: {$relativePath}");

                continue;
            }

            if (! $force && $squareImage->isSquare($absolutePath)) {
                $alreadySquare++;

                continue;
            }

            if ($dryRun) {
                $converted++;
                $this->line("Would convert: {$relativePath}");

                continue;
            }

            if ($squareImage->square($absolutePath, $force)) {
                $converted++;
                $this->line("Converted: {$relativePath}");
            } else {
                $failed++;
                $this->error("Failed: {$relativePath}");
            }
        }

        $this->newLine();
        $this->info(sprintf(
            '%s%d converted, %d already 1080x1080, %d excluded, %d missing, %d failed.',
            $dryRun ? '[dry-run] ' : '',
            $converted,
            $alreadySquare,
            $excluded,
            $missing,
            $failed,
        ));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param  array<int, string>  $paths
     * @return array<int, string>
     */
    private function collectOptionPaths(array $paths): array
    {
        $collected = [];

        foreach ($paths as $path) {
            $relativePath = ltrim(trim((string) $path), '/');

            if ($relativePath === '') {
                continue;
            }

            $absolutePath = public_path($relativePath);

            if (is_dir($absolutePath)) {
                foreach (File::allFiles($absolutePath) as $file) {
                    if (in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp'], true)) {
                        $collected[] = $relativePath.'/'.str_replace('\\', '/', $file->getRelativePathname());
                    }
                }

                continue;
            }

            $collected[] = $relativePath;
        }

        return array_values(array_unique($collected));
    }

    /**
     * @return array<int, string>
     */
    private function collectPaths(): array
    {
        $paths = [];

        foreach (self::IMAGE_COLUMNS as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            foreach (DB::table($table)->whereNotNull($column)->pluck($column) as $value) {
                $value = trim((string) $value);

                if ($value !== '') {
                    $paths[] = $value;
                }
            }
        }

        $viewFiles = [];

        foreach (self::VIEW_DIRECTORIES as $directory) {
            if (is_dir(base_path($directory))) {
                $viewFiles = array_merge($viewFiles, File::allFiles(base_path($directory)));
            }
        }

        foreach (self::VIEW_FILES as $file) {
            if (is_file(base_path($file))) {
                $viewFiles[] = new SplFileInfo(base_path($file));
            }
        }

        foreach ($viewFiles as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());

            if (preg_match_all("/asset\\(\\s*['\"]([^'\"]+\\.(?:jpe?g|jfif|png|webp|gif))['\"]/i", $contents, $matches) > 0) {
                foreach ($matches[1] as $match) {
                    $paths[] = $match;
                }
            }
        }

        return array_values(array_unique($paths));
    }
}
