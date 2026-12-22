<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $guarded = ['id'];

    protected static function booted()
    {
        static::saved(function () {
            Cache::forget('settings');
        });
        static::deleted(function () {
            Cache::forget('settings');
        });
    }

    public static function cached(): array
    {
        return Cache::rememberForever('settings', function () {
            return static::pluck('value', 'key')->all();
        });
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
