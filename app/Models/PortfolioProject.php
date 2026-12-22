<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortfolioProject extends Model
{
    use HasSeo;
    use LogsActivity;
    use Publishable;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'show_client' => 'boolean',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
        'area_sqft' => 'decimal:2',
    ];

    public function publicPath(): string
    {
        return '/projects/' . $this->slug;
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(PortfolioCategory::class, 'portfolio_category_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PortfolioImage::class)->orderBy('position');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_portfolio_project');
    }
}
