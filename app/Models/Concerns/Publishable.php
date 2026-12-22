<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Draft / published records. A published record with a future date is scheduled. */
trait Publishable
{
    public static function bootPublishable(): void
    {
        static::saving(function ($model) {
            if ($model->status === 'published' && !$model->published_at) {
                $model->published_at = now();
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), 'published')
            ->where($this->qualifyColumn('published_at'), '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->lte(now());
    }

    public function statusLabel(): string
    {
        if ($this->status !== 'published') {
            return 'Draft';
        }

        return $this->isPublished() ? 'Published' : 'Scheduled';
    }

    /** Whether visitors can open the record's own page. */
    public function hasPublicPage(): bool
    {
        return $this->isPublished();
    }
}
