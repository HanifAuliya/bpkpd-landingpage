<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $guarded = ['id'];

    /**
     * Salinan pengaturan di memori untuk satu request. Tanpa ini, setiap pemanggilan setting()
     * (puluhan per halaman) membaca ulang cache store, yang di driver database berarti satu query.
     *
     * @var array<string, mixed>|null
     */
    private static ?array $memo = null;

    public static function allCached(): array
    {
        return self::$memo ??= Cache::rememberForever('settings', fn () => static::pluck('value', 'key')->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::allCached()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        static::flushCache();
    }

    public static function flushCache(): void
    {
        Cache::forget('settings');
        self::$memo = null;
    }
}
