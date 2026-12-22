<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['variants' => 'array', 'folder_id' => 'integer'];

    private static $found = [];

    protected static function booted()
    {
        static::saved(function () {
            self::$found = [];
        });
        static::deleted(function () {
            self::$found = [];
        });
    }

    public function activityLabel(): string
    {
        return 'File "' . $this->original_name . '"';
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    /** Library record of an image path; looked up once per request. */
    public static function byPath(string $path): ?self
    {
        if (!array_key_exists($path, self::$found)) {
            self::$found[$path] = static::where('path', $path)->first();
        }

        return self::$found[$path];
    }

    public function srcset(): string
    {
        return collect($this->variants)->map(function ($path, $width) {
            return media_url($path) . ' ' . $width . 'w';
        })->implode(', ');
    }

    public function thumbUrl(): string
    {
        return media_url(collect($this->variants)->first() ?: $this->path);
    }
}
