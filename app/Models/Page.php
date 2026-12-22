<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasSeo;
    use LogsActivity;
    use Publishable;
    use SoftDeletes;

    public const TEMPLATES = ['default' => 'Standard page', 'landing' => 'Service / location landing page'];

    protected $guarded = ['id'];

    protected $casts = ['published_at' => 'datetime', 'is_system' => 'boolean'];

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('position')->orderBy('id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function isHome(): bool
    {
        return $this->template === 'home';
    }

    public function publicPath(): string
    {
        return $this->isHome() ? '/' : '/' . $this->slug;
    }

    public static function home(): ?self
    {
        return static::where('template', 'home')->first();
    }
}
