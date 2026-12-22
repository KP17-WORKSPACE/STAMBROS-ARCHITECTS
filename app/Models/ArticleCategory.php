<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ArticleCategory extends Model
{
    use HasSeo;
    use LogsActivity;

    protected $guarded = ['id'];

    public function publicPath(): string
    {
        return '/journal/category/' . $this->slug;
    }

    public function hasPublicPage(): bool
    {
        return $this->articles()->published()->exists();
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_category_pivot');
    }
}
