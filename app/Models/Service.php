<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasSeo;
    use LogsActivity;
    use Publishable;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'gallery' => 'array',
        'benefits' => 'array',
        'process' => 'array',
        'faqs' => 'array',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function publicPath(): string
    {
        return '/services/' . $this->slug;
    }

    /** A record without page text appears on cards only; an empty page would be thin content. */
    public function hasPublicPage(): bool
    {
        return $this->isPublished() && trim(strip_tags((string) $this->body)) !== '';
    }

    public function scopeWithPage(Builder $query): Builder
    {
        return $query->published()->whereNotNull('body')->where('body', '!=', '');
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_service');
    }

    public function portfolioProjects(): BelongsToMany
    {
        return $this->belongsToMany(PortfolioProject::class);
    }
}
