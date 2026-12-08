<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $setting = static::query()->where('key', $key)->first();
        } catch (\Throwable) {
            return $default;
        }

        if (! $setting || $setting->value === null || $setting->value === '') {
            return $default;
        }

        return $setting->value;
    }

    public static function getSecret(string $key, mixed $default = null): mixed
    {
        $value = static::get($key);
        if (! is_string($value) || $value === '') {
            return $default;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value;
        }
    }

    public static function set(string $key, mixed $value, bool $encrypt = false): void
    {
        if (is_string($value) && $value !== '' && $encrypt) {
            $value = Crypt::encryptString($value);
        }

        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
