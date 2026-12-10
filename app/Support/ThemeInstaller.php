<?php

namespace App\Support;

use App\Models\Theme;
use Illuminate\Support\Facades\File;
use ZipArchive;

/**
 * Validates and installs a CSS-only theme package (.zip).
 *
 * Package layout (theme.json + theme.css are required):
 *   theme.json   {"name": "...", "slug": "my-theme", "version": "1.0.0", ...}
 *   theme.css
 *   preview.png  (optional)
 *   images/*.png|jpg|webp|gif   fonts/*.woff|woff2|ttf|otf
 *
 * No JavaScript, HTML, PHP or SVG is ever accepted.
 */
class ThemeInstaller
{
    public const MAX_FILES = 150;
    public const MAX_FILE_BYTES = 4 * 1024 * 1024;
    public const MAX_TOTAL_BYTES = 12 * 1024 * 1024;
    public const MAX_CSS_BYTES = 1024 * 1024;

    public const IMAGE_EXT = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
    public const FONT_EXT = ['woff', 'woff2', 'ttf', 'otf'];

    public const MIME = [
        'css' => 'text/css; charset=utf-8',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp', 'gif' => 'image/gif',
        'woff' => 'font/woff', 'woff2' => 'font/woff2',
        'ttf' => 'font/ttf', 'otf' => 'font/otf',
    ];

    public static function install(string $zipPath): Theme
    {
        if (! class_exists(ZipArchive::class)) {
            throw new ThemeException('The PHP zip extension is not enabled on this server.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new ThemeException('That file is not a valid zip archive.');
        }

        try {
            $files = self::readEntries($zip);
        } finally {
            $zip->close();
        }

        $meta = self::readMeta($files);
        self::validateAssets($files);
        self::validateCss($files['theme.css'], $files);

        // --- preview ---------------------------------------------------
        $preview = $meta['preview'] ?? (isset($files['preview.png']) ? 'preview.png' : null);
        if ($preview !== null) {
            if (! isset($files[$preview]) || ! in_array(self::ext($preview), self::IMAGE_EXT, true)) {
                throw new ThemeException('"preview" in theme.json must point to an image inside the package.');
            }
        }

        // --- write to disk (temp dir first, then swap) -----------------
        $root = storage_path('app/themes');
        File::ensureDirectoryExists($root);

        $tmp = $root . '/.tmp-' . bin2hex(random_bytes(6));
        $final = $root . '/' . $meta['slug'];
        $old = null;

        try {
            foreach ($files as $path => $bytes) {
                $dest = $tmp . '/' . $path;
                File::ensureDirectoryExists(dirname($dest));
                file_put_contents($dest, $bytes);
            }

            if (is_dir($final)) {
                $old = $root . '/.old-' . bin2hex(random_bytes(6));
                rename($final, $old);
            }
            rename($tmp, $final);
        } catch (\Throwable $e) {
            File::deleteDirectory($tmp);
            if ($old && ! is_dir($final)) {
                rename($old, $final);
            }
            throw new ThemeException('Could not save the theme files: ' . $e->getMessage());
        }

        if ($old) {
            File::deleteDirectory($old);
        }

        $existing = Theme::where('slug', $meta['slug'])->exists();

        $theme = Theme::updateOrCreate(
            ['slug' => $meta['slug']],
            [
                'name'        => $meta['name'],
                'version'     => $meta['version'],
                'author'      => $meta['author'],
                'description' => $meta['description'],
                'preview'     => $preview,
            ] + ($existing ? [] : ['is_enabled' => true, 'is_pro' => false, 'is_default' => false])
        );
        $theme->touch(); // bump updated_at so browsers re-fetch the new CSS

        return $theme;
    }

    public static function delete(Theme $theme): void
    {
        File::deleteDirectory($theme->directory());
    }

    // ------------------------------------------------------------------

    /** @return array<string,string> relative path => bytes */
    private static function readEntries(ZipArchive $zip): array
    {
        if ($zip->numFiles < 1 || $zip->numFiles > self::MAX_FILES) {
            throw new ThemeException('The zip must contain between 1 and ' . self::MAX_FILES . ' files.');
        }

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i, ZipArchive::FL_UNCHANGED);
            if ($name === false) {
                continue;
            }
            $name = str_replace('\\', '/', $name);

            if (str_ends_with($name, '/')) {
                continue; // directory entry
            }
            if (str_starts_with($name, '__MACOSX/') || basename($name) === '.DS_Store' || basename($name) === 'Thumbs.db') {
                continue; // harmless OS junk
            }
            if (str_contains($name, "\0") || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name)) {
                throw new ThemeException('The zip contains an unsafe file path.');
            }
            foreach (explode('/', $name) as $seg) {
                if ($seg === '..' || $seg === '.' || $seg === '') {
                    throw new ThemeException('The zip contains an unsafe file path.');
                }
            }

            // refuse symbolic links
            $opsys = null;
            $attr = null;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === ZipArchive::OPSYS_UNIX
                && ((($attr >> 16) & 0170000) === 0120000)) {
                throw new ThemeException('Symbolic links are not allowed in a theme.');
            }

            $entries[$i] = $name;
        }

        if (! $entries) {
            throw new ThemeException('The zip is empty.');
        }

        // Support one wrapping folder (what most zip tools create).
        $prefix = '';
        if (! in_array('theme.json', $entries, true)) {
            $tops = array_unique(array_map(fn ($n) => explode('/', $n)[0], $entries));
            if (count($tops) === 1 && in_array($tops[0] . '/theme.json', $entries, true)) {
                $prefix = $tops[0] . '/';
            } else {
                throw new ThemeException('theme.json was not found at the top of the zip.');
            }
        }

        $files = [];
        $total = 0;
        foreach ($entries as $i => $name) {
            if ($prefix !== '') {
                if (! str_starts_with($name, $prefix)) {
                    throw new ThemeException('All files must be inside one folder.');
                }
                $name = substr($name, strlen($prefix));
            }

            // read with a hard cap so a lying header can't bomb us
            $stream = $zip->getStream($zip->getNameIndex($i, ZipArchive::FL_UNCHANGED));
            if (! $stream) {
                throw new ThemeException('Could not read "' . $name . '" from the zip.');
            }
            $bytes = '';
            while (! feof($stream)) {
                $chunk = fread($stream, 65536);
                if ($chunk === false) {
                    break;
                }
                $bytes .= $chunk;
                if (strlen($bytes) > self::MAX_FILE_BYTES) {
                    fclose($stream);
                    throw new ThemeException('"' . $name . '" is larger than ' . (self::MAX_FILE_BYTES / 1048576) . ' MB.');
                }
            }
            fclose($stream);

            $total += strlen($bytes);
            if ($total > self::MAX_TOTAL_BYTES) {
                throw new ThemeException('The theme is larger than ' . (self::MAX_TOTAL_BYTES / 1048576) . ' MB when unpacked.');
            }

            $files[$name] = $bytes;
        }

        return $files;
    }

    private static function readMeta(array $files): array
    {
        if (! isset($files['theme.css'])) {
            throw new ThemeException('theme.css was not found in the package.');
        }

        $json = json_decode($files['theme.json'] ?? '', true);
        if (! is_array($json)) {
            throw new ThemeException('theme.json is not valid JSON.');
        }

        $name = trim((string) ($json['name'] ?? ''));
        $slug = trim((string) ($json['slug'] ?? ''));

        if ($name === '' || mb_strlen($name) > 60) {
            throw new ThemeException('theme.json needs a "name" (max 60 characters).');
        }
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) > 40) {
            throw new ThemeException('theme.json needs a "slug" using only lowercase letters, numbers and dashes (max 40).');
        }

        $version = trim((string) ($json['version'] ?? '1.0.0'));
        if (! preg_match('/^[0-9A-Za-z.\-+]{1,20}$/', $version)) {
            throw new ThemeException('"version" in theme.json is not valid.');
        }

        return [
            'name'        => $name,
            'slug'        => $slug,
            'version'     => $version,
            'author'      => isset($json['author']) ? mb_substr(trim((string) $json['author']), 0, 60) : null,
            'description' => isset($json['description']) ? mb_substr(trim((string) $json['description']), 0, 300) : null,
            'preview'     => isset($json['preview']) ? ltrim(str_replace('\\', '/', (string) $json['preview']), './') : null,
        ];
    }

    private static function validateAssets(array $files): void
    {
        foreach ($files as $path => $bytes) {
            if (! preg_match('#^[A-Za-z0-9_\-./]+$#', $path)) {
                throw new ThemeException('"' . $path . '" has characters that are not allowed. Use letters, numbers, dashes, underscores and dots only.');
            }
            foreach (explode('/', $path) as $seg) {
                if ($seg[0] === '.') {
                    throw new ThemeException('Hidden files are not allowed ("' . $path . '").');
                }
            }
            if (preg_match('/\.(php\d?|phtml|phar|html?|js|mjs|svg|sh|exe|bat|htaccess)(\.|$)/i', $path)) {
                throw new ThemeException('"' . $path . '" is not an allowed file type. Themes are CSS, images and fonts only.');
            }

            $ext = self::ext($path);
            if ($path === 'theme.json') {
                continue;
            }
            if ($ext !== 'css' && ! in_array($ext, self::IMAGE_EXT, true) && ! in_array($ext, self::FONT_EXT, true)) {
                throw new ThemeException('"' . $path . '" is not an allowed file type (allowed: css, png, jpg, webp, gif, woff, woff2, ttf, otf).');
            }

            if (in_array($ext, self::IMAGE_EXT, true) && @getimagesizeFromString($bytes) === false) {
                throw new ThemeException('"' . $path . '" is not a real image.');
            }
            if (in_array($ext, self::FONT_EXT, true)) {
                $magic = substr($bytes, 0, 4);
                if (! in_array($magic, ['wOFF', 'wOF2', "\x00\x01\x00\x00", 'OTTO', 'true'], true)) {
                    throw new ThemeException('"' . $path . '" is not a real font file.');
                }
            }
            if ($ext === 'css' && $path !== 'theme.css' && strlen($bytes) > self::MAX_CSS_BYTES) {
                throw new ThemeException('"' . $path . '" is too large.');
            }
        }
    }

    /** Public so it can be unit-tested. $files lets url() targets be checked for existence. */
    public static function validateCss(string $css, array $files = []): void
    {
        if (strlen($css) > self::MAX_CSS_BYTES) {
            throw new ThemeException('theme.css is larger than 1 MB.');
        }
        if (! mb_check_encoding($css, 'UTF-8')) {
            throw new ThemeException('theme.css must be saved as UTF-8.');
        }

        $css = preg_replace('#/\*.*?\*/#s', ' ', $css) ?? $css;

        // Same text with quoted strings blanked out, for keyword checks.
        $bare = preg_replace('/"(?:[^"\\\\\n]|\\\\.)*"|\'(?:[^\'\\\\\n]|\\\\.)*\'/s', '""', $css) ?? $css;

        if (str_contains($bare, '\\')) {
            throw new ThemeException('theme.css uses backslash escapes outside of quoted text, which is not allowed.');
        }

        $lower = strtolower($bare);
        $banned = [
            '@import'      => '@import is not allowed (external code). Put everything in theme.css.',
            '@namespace'   => '@namespace is not allowed.',
            'expression('  => 'expression() is not allowed.',
            'javascript:'  => 'javascript: URLs are not allowed.',
            'vbscript:'    => 'vbscript: URLs are not allowed.',
            'behavior'     => '"behavior" is not allowed.',
            '-moz-binding' => '-moz-binding is not allowed.',
            'image-set('   => 'image-set() is not allowed. Use plain url() with a file in the package.',
        ];
        foreach ($banned as $needle => $msg) {
            if (str_contains($lower, $needle)) {
                throw new ThemeException('theme.css: ' . $msg);
            }
        }
        if (preg_match('/(?<![\w-])(?:src|image|cross-fade|element)\s*\(/', $lower)) {
            throw new ThemeException('theme.css uses a CSS function that can load outside content (src(), image(), cross-fade(), element()).');
        }

        // Every url(...) must be a local packaged file or a small inline image/font.
        preg_match_all('/url\(\s*(?:"([^"]*)"|\'([^\']*)\'|([^)\s"\']*))\s*\)/i', $css, $m, PREG_SET_ORDER);
        if (substr_count(strtolower($css), 'url(') !== count($m)) {
            throw new ThemeException('theme.css has a url() that could not be checked. Wrap file names in quotes, e.g. url("images/paper.png").');
        }

        foreach ($m as $hit) {
            $u = trim($hit[1] !== '' ? $hit[1] : ($hit[2] !== '' ? $hit[2] : ($hit[3] ?? '')));
            if ($u === '' || str_contains($u, '\\')) {
                throw new ThemeException('theme.css has an empty or unsafe url().');
            }
            if (stripos($u, 'data:') === 0) {
                if (! preg_match('#^data:(?:image/(?:png|jpe?g|gif|webp)|font/(?:woff2?|ttf|otf));base64,[A-Za-z0-9+/=]+$#i', $u)) {
                    throw new ThemeException('theme.css: only base64 png/jpg/gif/webp images and fonts may be inlined with data:.');
                }
                continue;
            }
            if (str_contains($u, ':') || str_starts_with($u, '//') || str_contains($u, '..') || str_contains($u, '?')) {
                throw new ThemeException('theme.css: "' . mb_substr($u, 0, 60) . '" is not allowed. Only files inside the package can be referenced (no external links).');
            }
            $rel = ltrim(preg_replace('#^\./#', '', $u), '/');
            $ext = self::ext($rel);
            if ($ext === 'css' || (! in_array($ext, self::IMAGE_EXT, true) && ! in_array($ext, self::FONT_EXT, true))) {
                throw new ThemeException('theme.css: url("' . $u . '") must point to an image or font file.');
            }
            if ($files && ! isset($files[$rel])) {
                throw new ThemeException('theme.css refers to "' . $rel . '" but that file is not in the zip.');
            }
        }
    }

    private static function ext(string $path): string
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }
}
