<?php

namespace App\Http\Controllers;

use App\Modules\ModuleManager;
use App\Themes\ThemeManager;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves the files in a theme's (or a module's) assets/ folder, so installing one is copying a folder: no build
 * step, no link into public/. Only known kinds of file, and never one outside that folder.
 */
class ThemeAssetController extends Controller
{
    private const TYPES = [
        'css' => 'text/css', 'js' => 'text/javascript', 'json' => 'application/json', 'map' => 'application/json',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif',
        'svg' => 'image/svg+xml', 'ico' => 'image/x-icon', 'avif' => 'image/avif',
        'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf', 'txt' => 'text/plain',
        'mp4' => 'video/mp4', 'webm' => 'video/webm',
    ];

    public function theme(ThemeManager $themes, string $theme, string $path)
    {
        return $this->send($themes->find($theme)?->path('assets'), $path);
    }

    public function module(ModuleManager $modules, string $module, string $path)
    {
        $found = $modules->find($module);
        return $this->send($found?->enabled ? $found->path('assets') : null, $path);
    }

    /**
     * A file the owner uploaded (a news post's picture, the picture of link previews), where the web server has no
     * public/storage link to hand it out itself: a copied folder is a working site.
     */
    public function upload(string $path)
    {
        return $this->send(storage_path('app/public'), $path, 'public, max-age=86400');
    }

    private function send(?string $root, string $path, string $cache = 'public, max-age=31536000, immutable'): BinaryFileResponse
    {
        $type = self::TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
        abort_if($root === null || $type === null || str_contains($path, '..') || str_contains($path, "\0"), 404);

        $base = realpath($root);
        $file = realpath($root.'/'.$path);
        abort_if(! $base || ! $file || ! is_file($file) || ! str_starts_with($file, $base.DIRECTORY_SEPARATOR), 404);

        return response()->file($file, [
            'Content-Type' => $type,
            'Cache-Control' => $cache,   // a theme's addresses carry ?v=<changed>
            'X-Content-Type-Options' => 'nosniff',
            // Opened by itself, a file is a document: an SVG could carry a script. Nothing in it may run or load.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:; sandbox",
        ]);
    }
}
