<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use HasSeo;
    use LogsActivity;
    use Publishable;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'faqs' => 'array',
        'show_toc' => 'boolean',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::saving(function (self $article) {
            preg_match_all('/\S+/u', strip_tags((string) $article->body), $words);
            $article->reading_minutes = max(1, (int) ceil(count($words[0]) / 200));
        });
    }

    public function publicPath(): string
    {
        return '/journal/' . $this->slug;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ArticleCategory::class, 'article_category_pivot');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ArticleTag::class, 'article_tag_pivot');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'article_service');
    }

    public function portfolioProjects(): BelongsToMany
    {
        return $this->belongsToMany(PortfolioProject::class, 'article_portfolio_project');
    }

    public function related(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'article_related', 'article_id', 'related_article_id');
    }
}
