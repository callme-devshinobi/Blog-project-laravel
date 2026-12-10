<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Helpers for the web installer (/install).
 * Kept dependency-free on purpose: it runs before the database exists.
 */
class Installer
{
    public static function lockPath(): string
    {
        return storage_path('app/installed.lock');
    }

    public static function installed(): bool
    {
        if (is_file(self::lockPath())) {
            return true;
        }

        // An existing site (your own dev copy, or an upgrade) that already has a
        // key and migrated tables counts as installed, so it never sees the wizard.
        try {
            if (is_file(base_path('.env'))
                && filled(config('app.key'))
                && Schema::hasTable('users')
                && Schema::hasTable('blogs')) {
                self::lock();
                return true;
            }
        } catch (\Throwable $e) {
            // database not reachable / not set up yet
        }

        return false;
    }

    public static function lock(): void
    {
        @file_put_contents(self::lockPath(), 'Installed ' . date('c') . PHP_EOL);
    }

    /** Stable per-install key used ONLY while the wizard runs (before a real APP_KEY exists). */
    public static function temporaryKey(): string
    {
        return 'base64:' . base64_encode(hash('sha256', base_path() . '|devnotes-installer', true));
    }

    /**
     * @return array{checks: array<int,array{label:string,ok:bool,required:bool,hint:string}>, passed: bool}
     */
    public static function requirements(): array
    {
        $checks = [];
        $add = function (string $label, bool $ok, bool $required = true, string $hint = '') use (&$checks) {
            $checks[] = compact('label', 'ok', 'required', 'hint');
        };

        $add('PHP 8.3 or newer (you have ' . PHP_VERSION . ')', PHP_VERSION_ID >= 80300, true,
            'In cPanel open "Select PHP Version" (or "MultiPHP Manager") and choose PHP 8.3+.');

        foreach (['ctype', 'curl', 'dom', 'fileinfo', 'json', 'mbstring', 'openssl', 'pdo', 'tokenizer', 'xml', 'zip'] as $ext) {
            $add("PHP extension: {$ext}", extension_loaded($ext), true,
                'Enable it in cPanel > Select PHP Version > Extensions.');
        }

        $add('PHP extension: pdo_mysql or pdo_sqlite', extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite'), true,
            'Enable pdo_mysql (MySQL) in cPanel > Select PHP Version > Extensions.');

        $paths = [
            'storage/'            => storage_path(),
            'storage/app/'        => storage_path('app'),
            'storage/framework/'  => storage_path('framework'),
            'storage/logs/'       => storage_path('logs'),
            'bootstrap/cache/'    => base_path('bootstrap/cache'),
        ];
        foreach ($paths as $label => $path) {
            $add("Writable folder: {$label}", is_dir($path) && is_writable($path), true,
                'Set the folder permission to 775 (File Manager > right click > Change Permissions).');
        }

        $envOk = is_file(base_path('.env')) ? is_writable(base_path('.env')) : is_writable(base_path());
        $add('Can create / edit the .env file', $envOk, true, 'Make the project folder (or .env) writable by PHP.');

        $add('Compiled assets found (public/build)', is_file(public_path('build/manifest.json')), true,
            'Run "npm run build" before uploading, and upload the public/build folder.');

        $add('Can create a storage link (optional)', function_exists('symlink'), false,
            'Optional. If symlink() is disabled the installer copies the folder instead.');

        $passed = true;
        foreach ($checks as $c) {
            if ($c['required'] && ! $c['ok']) {
                $passed = false;
            }
        }

        return ['checks' => $checks, 'passed' => $passed];
    }

    /** Update (or add) KEY=value lines in .env, starting from .env.example if needed. */
    public static function writeEnv(array $values): void
    {
        $path = base_path('.env');

        if (is_file($path)) {
            $contents = file_get_contents($path);
        } elseif (is_file(base_path('.env.example'))) {
            $contents = file_get_contents(base_path('.env.example'));
        } else {
            $contents = '';
        }

        foreach ($values as $key => $value) {
            $line = $key . '=' . self::formatEnvValue((string) $value);
            $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

            if (preg_match($pattern, $contents)) {
                // callback form so "$1" or "\" in a password can't be read as a back-reference
                $contents = preg_replace_callback($pattern, fn () => $line, $contents, 1);
            } else {
                $contents = rtrim($contents, "\r\n") . PHP_EOL . $line . PHP_EOL;
            }
        }

        if (file_put_contents($path, $contents) === false) {
            throw new \RuntimeException('Could not write the .env file. Check the folder permissions.');
        }
    }

    private static function formatEnvValue(string $v): string
    {
        if ($v === '') {
            return '';
        }
        if (preg_match('/^[A-Za-z0-9_\-.:\/@+,]+$/', $v)) {
            return $v;
        }

        return '"' . str_replace(['\\', '"', '$', "\n", "\r"], ['\\\\', '\\"', '\\$', '', ''], $v) . '"';
    }
}
