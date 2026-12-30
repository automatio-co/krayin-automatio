<?php

namespace Automatio\Krayin;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Webkul\Core\Models\CoreConfig;

/**
 * The API key of this installation. It is stored encrypted and never sent to the browser.
 */
class Settings
{
    private const CODE = 'automatio.api_key';

    public static function key(): string
    {
        $stored = CoreConfig::query()->where('code', self::CODE)->value('value');

        try {
            return $stored ? Crypt::decryptString($stored) : '';
        } catch (DecryptException) {
            // APP_KEY has changed since. The key has to be typed in again.
            return '';
        }
    }

    public static function save(string $key): void
    {
        CoreConfig::query()->updateOrCreate(['code' => self::CODE], ['value' => Crypt::encryptString($key)]);
    }

    public static function forget(): void
    {
        CoreConfig::query()->where('code', self::CODE)->delete();
    }
}
