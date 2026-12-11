<?php

namespace App\Support;

use Filament\Forms\Components\BaseFileUpload;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Filament drops the URL of any stored file whose name contains a raw
 * space, because `Str::sanitizeUrl()` returns null for it. FilePond then
 * has nothing to preview and renders the entry as a bare name and size,
 * so a saved image disappears from the form on the next page load.
 *
 * The default behaviour is reused and only the rejected URL is rebuilt
 * with every path segment encoded, which `Str::sanitizeUrl()` accepts.
 */
final class StoredFileUrl
{
    /**
     * @return array{name: string, size: int, type: string|null, url: string|null}|null
     */
    public static function resolve(BaseFileUpload $component, string $file, string|array|null $storedFileNames): ?array
    {
        $uploadedFile = $component->getUploadedFile($file, $storedFileNames);

        if ($uploadedFile === null || ($uploadedFile['url'] ?? null) !== null) {
            return $uploadedFile;
        }

        $encodedPath = implode('/', array_map('rawurlencode', explode('/', $file)));

        $uploadedFile['url'] = Str::sanitizeUrl(Storage::disk($component->getDiskName())->url($encodedPath));

        return $uploadedFile;
    }
}
