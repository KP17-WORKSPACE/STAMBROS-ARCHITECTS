<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'status_code' => 'integer'];

    public function activityLabel(): string
    {
        return 'Redirect "' . $this->from_path . '"';
    }

    /** Path form used for storing and matching: leading slash, no trailing slash, no query or host. */
    public static function normalise(string $url): string
    {
        $path = parse_url(trim($url), PHP_URL_PATH) ?: '/';

        return '/' . trim(rawurldecode($path), '/');
    }
}
