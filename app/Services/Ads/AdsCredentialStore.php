<?php

namespace App\Services\Ads;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

class AdsCredentialStore
{
    private const PREFIX = 'enc:';

    /**
     * Encrypt and persist a sensitive credential in the settings table.
     */
    public static function setSecret(string $key, string $plainValue): void
    {
        $trimmed = trim($plainValue);
        if ($trimmed === '') {
            Setting::set($key, '', 'text');
            return;
        }

        Setting::set($key, self::PREFIX . Crypt::encryptString($trimmed), 'text');
    }

    /**
     * Retrieve and decrypt a sensitive credential, falling back to env() if unset.
     */
    public static function getSecret(string $settingKey, string $envKey): string
    {
        $stored = trim((string) Setting::get($settingKey, ''));
        if ($stored !== '') {
            if (str_starts_with($stored, self::PREFIX)) {
                try {
                    return trim(Crypt::decryptString(substr($stored, strlen(self::PREFIX))));
                } catch (\Throwable) {
                    return '';
                }
            }
            return $stored;
        }

        return trim((string) env($envKey, ''));
    }

    public static function hasSecret(string $settingKey, string $envKey): bool
    {
        return self::getSecret($settingKey, $envKey) !== '';
    }
}
