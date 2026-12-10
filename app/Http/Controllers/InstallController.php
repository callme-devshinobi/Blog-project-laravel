<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\User;
use App\Support\Installer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Web installer. Reachable only until storage/app/installed.lock exists. */
class InstallController extends Controller
{
    /** Step 1: server requirements */
    public function requirements()
    {
        return view('install.requirements', Installer::requirements());
    }

    /** Step 2: the form */
    public function form(Request $request)
    {
        if (! Installer::requirements()['passed']) {
            return redirect('/install');
        }

        return view('install.setup', [
            'defaultUrl' => $request->getSchemeAndHttpHost(),
        ]);
    }

    /** Step 3: do it */
    public function run(Request $request)
    {
        if (! Installer::requirements()['passed']) {
            return redirect('/install');
        }

        $d = $request->validate([
            'app_name'       => ['required', 'string', 'max:60'],
            'app_url'        => ['required', 'url', 'max:200'],
            'db_driver'      => ['required', 'in:mysql,sqlite'],
            'db_host'        => ['required_if:db_driver,mysql', 'nullable', 'string', 'max:190'],
            'db_port'        => ['nullable', 'integer', 'between:1,65535'],
            'db_database'    => ['required_if:db_driver,mysql', 'nullable', 'string', 'max:64'],
            'db_username'    => ['required_if:db_driver,mysql', 'nullable', 'string', 'max:64'],
            'db_password'    => ['nullable', 'string', 'max:190'],
            'admin_name'     => ['required', 'string', 'max:255'],
            'admin_email'    => ['required', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'mail_host'      => ['nullable', 'string', 'max:190'],
            'mail_port'      => ['nullable', 'integer', 'between:1,65535'],
            'mail_username'  => ['nullable', 'string', 'max:190'],
            'mail_password'  => ['nullable', 'string', 'max:190'],
            'mail_encryption'=> ['nullable', 'in:tls,ssl,none'],
            'mail_from'      => ['nullable', 'email', 'max:190'],
        ]);

        $secrets = ['db_password', 'admin_password', 'admin_password_confirmation', 'mail_password'];
        $fail = fn (string $message) => back()->withInput($request->except($secrets))->withErrors(['install' => $message]);

        // ---- 1. connect + make sure the database is empty -----------------
        $connection = $this->connectionConfig($d);

        try {
            if ($d['db_driver'] === 'sqlite' && ! is_file($connection['database'])) {
                if (@touch($connection['database']) === false) {
                    return $fail('Could not create database/database.sqlite. Check the database folder permissions.');
                }
            }

            config(['database.connections.install' => $connection]);
            DB::purge('install');
            DB::connection('install')->getPdo();

            if (count(Schema::connection('install')->getTables()) > 0) {
                return $fail('That database already contains tables. Create a new, empty database for this installation.');
            }
        } catch (\Throwable $e) {
            return $fail('Could not connect to the database: ' . $this->cleanMessage($e->getMessage()));
        }

        // ---- 2. build the tables --------------------------------------------
        config(['database.default' => 'install']);

        try {
            $exit = Artisan::call('migrate', ['--database' => 'install', '--force' => true]);
            if ($exit !== 0) {
                throw new \RuntimeException(trim(Artisan::output()));
            }
        } catch (\Throwable $e) {
            $this->rollBack();

            return $fail('Setting up the database tables failed: ' . $this->cleanMessage($e->getMessage()));
        }



                // default categories (safe to re-run; uses firstOrCreate)
        try {
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DefaultCategoriesSeeder', '--database' => 'install', '--force' => true]);
        } catch (\Throwable $e) {
            $this->rollBack();

            return $fail('Adding the default categories failed: ' . $this->cleanMessage($e->getMessage()));
        }

        // ---- 3. administrator account + their blog -------------------------
        try {
            DB::transaction(function () use ($d) {
                $columns = Schema::getColumnListing('users');

                $attributes = [
                    'name'     => $d['admin_name'],
                    'email'    => strtolower($d['admin_email']),
                    'password' => Hash::make($d['admin_password']),
                    'is_admin' => true,
                ];
                if (in_array('email_verified_at', $columns, true)) {
                    $attributes['email_verified_at'] = now();
                }

                $user = (new User())->forceFill($attributes);
                $user->save();

                $subdomain = Str::slug($d['admin_name']) ?: 'owner';
                if (in_array($subdomain, ['admin', 'www', 'api', 'app'], true)) {
                    $subdomain .= '-blog';
                }
                $base = $subdomain;
                $i = 1;
                while (Blog::where('subdomain', $subdomain)->exists()) {
                    $subdomain = $base . '-' . $i++;
                }

                Blog::create([
                    'user_id'   => $user->id,
                    'subdomain' => $subdomain,
                    'title'     => $d['admin_name'] . "'s Blog",
                ]);
            });
        } catch (\Throwable $e) {
            $this->rollBack();

            return $fail('Creating the administrator account failed: ' . $this->cleanMessage($e->getMessage()));
        }

        // ---- 4. write .env ----------------------------------------------------
        $env = [
            'APP_NAME'    => $d['app_name'],
            'APP_ENV'     => 'production',
            'APP_DEBUG'   => 'false',
            'APP_URL'     => rtrim($d['app_url'], '/'),
            'APP_KEY'     => 'base64:' . base64_encode(random_bytes(32)),
            'DB_CONNECTION' => $d['db_driver'],
        ];

        if ($d['db_driver'] === 'mysql') {
            $env += [
                'DB_HOST'     => $d['db_host'],
                'DB_PORT'     => $d['db_port'] ?: '3306',
                'DB_DATABASE' => $d['db_database'],
                'DB_USERNAME' => $d['db_username'],
                'DB_PASSWORD' => $d['db_password'] ?? '',
            ];
        } else {
            $env += ['DB_DATABASE' => $connection['database']];
        }

        if (filled($d['mail_host'] ?? null)) {
            $env += [
                'MAIL_MAILER'       => 'smtp',
                'MAIL_HOST'         => $d['mail_host'],
                'MAIL_PORT'         => $d['mail_port'] ?: '587',
                'MAIL_USERNAME'     => $d['mail_username'] ?? '',
                'MAIL_PASSWORD'     => $d['mail_password'] ?? '',
                'MAIL_SCHEME'       => ($d['mail_encryption'] ?? 'tls') === 'ssl' ? 'smtps' : 'smtp',
                'MAIL_FROM_ADDRESS' => $d['mail_from'] ?: $d['admin_email'],
                'MAIL_FROM_NAME'    => $d['app_name'],
            ];
        } else {
            $env += ['MAIL_MAILER' => 'log'];
        }

        try {
            Installer::writeEnv($env);
        } catch (\Throwable $e) {
            $this->rollBack();

            return $fail($this->cleanMessage($e->getMessage()));
        }

        // ---- 5. finishing touches -------------------------------------------
        try {
            Artisan::call('config:clear');
        } catch (\Throwable $e) {
        }

        $linked = is_link(public_path('storage')) || is_dir(public_path('storage'));
        if (! $linked) {
            try {
                Artisan::call('storage:link');
                $linked = is_link(public_path('storage')) || is_dir(public_path('storage'));
            } catch (\Throwable $e) {
            }
        }

        Installer::lock();

        return view('install.done', [
            'adminEmail' => $d['admin_email'],
            'appUrl'     => rtrim($d['app_url'], '/'),
            'linked'     => $linked,
            'mailSet'    => filled($d['mail_host'] ?? null),
        ]);
    }

    // ------------------------------------------------------------------

    private function connectionConfig(array $d): array
    {
        if ($d['db_driver'] === 'sqlite') {
            return [
                'driver'                  => 'sqlite',
                'database'                => database_path('database.sqlite'),
                'prefix'                  => '',
                'foreign_key_constraints' => true,
            ];
        }

        return [
            'driver'    => 'mysql',
            'host'      => $d['db_host'],
            'port'      => $d['db_port'] ?: '3306',
            'database'  => $d['db_database'],
            'username'  => $d['db_username'],
            'password'  => $d['db_password'] ?? '',
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
            'strict'    => true,
            'engine'    => null,
            'options'   => [\PDO::ATTR_TIMEOUT => 8],
        ];
    }

    /** The database was empty when we started, so a failed install can safely be wiped. */
    private function rollBack(): void
    {
        try {
            Schema::connection('install')->dropAllTables();
        } catch (\Throwable $e) {
        }
    }

    private function cleanMessage(string $m): string
    {
        $m = preg_replace('/\s+/', ' ', strip_tags($m)) ?? $m;

        return Str::limit(trim($m), 300);
    }
}
