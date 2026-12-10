<?php

namespace App\Http\Controllers;

use App\Support\ThemeInstaller;

/** Serves files from storage/app/themes/{slug}/ (CSS, images, fonts only). */
class ThemeAssetController extends Controller
{
    public function show(string $slug, string $path)
    {
        abort_unless(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug), 404);
        abort_unless(preg_match('#^[A-Za-z0-9_\-./]+$#', $path) && ! str_contains($path, '..'), 404);

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ThemeInstaller::MIME[$ext] ?? null;
        abort_unless($mime, 404);

        $base = realpath(storage_path('app/themes/' . $slug));
        abort_unless($base, 404);

        $file = realpath($base . '/' . $path);
        abort_unless($file && str_starts_with($file, $base . DIRECTORY_SEPARATOR) && is_file($file), 404);

        return response()->file($file, [
            'Content-Type'            => $mime,
            'X-Content-Type-Options'  => 'nosniff',
            'Cache-Control'           => $ext === 'css' ? 'public, max-age=86400' : 'public, max-age=3600',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:; font-src data:",
        ]);
    }
}
