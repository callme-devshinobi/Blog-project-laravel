<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Admin-managed SMTP settings. When saved, they replace the MAIL_* values in .env. */
class MailSettings
{
    public const KEYS = ['host', 'port', 'encryption', 'username', 'password', 'from_address', 'from_name', 'contact_recipient'];

    public static function all(): array
    {
        try {
            return DB::table('mail_settings')->pluck('value', 'key')->all();
        } catch (\Throwable) {
            return [];   // table not migrated yet
        }
    }

    public static function get(string $key): ?string
    {
        $v = self::all()[$key] ?? null;

        return filled($v) ? $v : null;
    }

    public static function apply(): void
    {
        $v = self::all();

        if (blank($v['host'] ?? null)) {
            return;   // nothing saved: keep using .env
        }

        $password = null;
        if (filled($v['password'] ?? null)) {
            try {
                $password = Crypt::decryptString($v['password']);
            } catch (\Throwable) {
                $password = null;
            }
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.url' => null,
            'mail.mailers.smtp.host' => $v['host'],
            'mail.mailers.smtp.port' => (int) ($v['port'] ?? 587),
            // ssl = implicit TLS (port 465); tls = STARTTLS (port 587)
            'mail.mailers.smtp.scheme' => ($v['encryption'] ?? 'tls') === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => $v['username'] ?? null,
            'mail.mailers.smtp.password' => $password,
            'mail.mailers.smtp.timeout' => 15,
        ]);

        if (filled($v['from_address'] ?? null)) {
            config(['mail.from.address' => $v['from_address'], 'mail.from.name' => $v['from_name'] ?? config('app.name')]);
        }
    }

    public static function save(array $data): void
    {
        foreach (self::KEYS as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if ($key === 'password') {
                if ($value === null || $value === '') {
                    continue;   // blank = keep the saved password
                }
                $value = Crypt::encryptString($value);
            }
            DB::table('mail_settings')->updateOrInsert(['key' => $key], ['value' => (string) ($value ?? '')]);
        }
    }

    public static function hasPassword(): bool
    {
        return filled(self::all()['password'] ?? null);
    }
}
