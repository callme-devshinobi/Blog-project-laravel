<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Admin-managed PayPal settings. Saved values override the .env ones. */
class PaypalSettings
{
    public const KEYS = ['enabled', 'mode', 'client_id', 'secret', 'webhook_id', 'price', 'currency', 'months'];

    public static function all(): array
    {
        try {
            return DB::table('paypal_settings')->pluck('value', 'key')->all();
        } catch (\Throwable) {
            return [];   // table not migrated yet
        }
    }

    public static function apply(): void
    {
        foreach (self::all() as $key => $value) {
            if (! in_array($key, self::KEYS, true) || $value === null || $value === '') {
                continue;
            }
            if ($key === 'secret') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (\Throwable) {
                    continue;
                }
            }
            if ($key === 'enabled') {
                $value = (bool) $value;
            }
            config(['services.paypal.'.$key => $value]);
        }
    }

    public static function save(array $data): void
    {
        foreach (self::KEYS as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if ($key === 'secret') {
                if ($value === null || $value === '') {
                    continue;   // blank = keep the saved secret
                }
                $value = Crypt::encryptString($value);
            }
            DB::table('paypal_settings')->updateOrInsert(['key' => $key], ['value' => (string) $value]);
        }
    }

    public static function hasSecret(): bool
    {
        return filled(self::all()['secret'] ?? null) || filled(env('PAYPAL_SECRET'));
    }
}
