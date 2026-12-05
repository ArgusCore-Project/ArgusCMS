<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Unpacks a module or theme that was uploaded as a .zip into its folder. The zip must hold the manifest
 * (module.json / theme.json) at its top or inside one folder; every entry is checked so nothing lands outside.
 */
class PackageZip
{
    /** More than any module or theme holds; an archive beyond it is one made to fill the disk. */
    public const MAX_FILES = 5000;

    public const MAX_BYTES = 300 * 1024 * 1024;

    /** @return array the manifest, with the folder the package was unpacked into as "dir" */
    public static function install(string $zipPath, string $root, string $manifest): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException(__('The file is not a zip archive.'));
        }

        // Where the manifest is: at the top, or one folder down (a zip of the folder itself)
        $prefix = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === $manifest || preg_match('#^[^/]+/'.preg_quote($manifest, '#').'$#', $name)) {
                $prefix = substr($name, 0, -strlen($manifest));
                break;
            }
        }
        if ($prefix === null) {
            throw new RuntimeException(__('The archive has no :file.', ['file' => $manifest]));
        }

        $data = json_decode((string) $zip->getFromName($prefix.$manifest), true);
        $slug = is_array($data) ? (string) ($data['slug'] ?? '') : '';
        if (! preg_match('/^[a-z][a-z0-9-]{1,39}$/', $slug)) {
            throw new RuntimeException(__('The :file has no valid "slug" (lower-case letters, digits and dashes).', ['file' => $manifest]));
        }

        $bytes = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $bytes += (int) ($zip->statIndex($i)['size'] ?? 0);
        }
        if ($zip->numFiles > self::MAX_FILES || $bytes > self::MAX_BYTES) {
            $zip->close();
            throw new RuntimeException(__('The archive holds more than a module or theme does (:files files, :size MB unpacked).', ['files' => $zip->numFiles ?: '?', 'size' => (int) round($bytes / 1048576)]));
        }

        $target = rtrim($root, '/').'/'.$slug;
        $staging = $target.'.new';
        File::deleteDirectory($staging);
        File::ensureDirectoryExists($staging);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($prefix !== '' && ! str_starts_with($name, $prefix)) {
                continue;
            }
            $relative = substr($name, strlen($prefix));
            if ($relative === '' || str_contains($relative, '..') || str_starts_with($relative, '/') || str_contains($relative, "\0") || str_contains($relative, '\\')) {
                continue;
            }
            $path = $staging.'/'.$relative;
            if (str_ends_with($relative, '/')) {
                File::ensureDirectoryExists($path);
                continue;
            }
            File::ensureDirectoryExists(dirname($path));
            file_put_contents($path, $zip->getFromIndex($i));
        }
        $zip->close();

        File::deleteDirectory($target);
        File::moveDirectory($staging, $target);

        return $data + ['dir' => $target];
    }
}
