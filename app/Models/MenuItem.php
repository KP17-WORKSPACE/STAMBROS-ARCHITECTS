<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class MenuItem extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted()
    {
        static::saved(function () {
            Cache::forget('menus');
        });
        static::deleted(function () {
            Cache::forget('menus');
        });
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /** Active links of a menu location, as plain arrays. */
    public static function forLocation(string $location): array
    {
        $menus = Cache::rememberForever('menus', function () {
            return Menu::with('items')->get()->mapWithKeys(function (Menu $menu) {
                return [$menu->location => $menu->items->where('is_active', true)
                    ->map->only(['label', 'url', 'style'])->values()->all()];
            })->all();
        });

        return $menus[$location] ?? [];
    }
}
