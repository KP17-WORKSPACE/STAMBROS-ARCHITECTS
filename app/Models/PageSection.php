<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageSection extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = ['content' => 'array', 'draft_content' => 'array', 'is_visible' => 'boolean'];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function definition(): array
    {
        return config('sections.' . $this->type, []);
    }

    /** Content to show; the preview uses unpublished edits where there are any. */
    public function contentFor(bool $preview): array
    {
        return ($preview && $this->draft_content !== null ? $this->draft_content : $this->content) ?? [];
    }
}
