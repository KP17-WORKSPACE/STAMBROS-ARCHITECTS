<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUp extends Model
{
    public const TYPES = ['call' => 'Call', 'meeting' => 'Meeting', 'site_visit' => 'Site visit', 'email' => 'Email', 'whatsapp' => 'WhatsApp', 'proposal' => 'Proposal'];

    protected $guarded = ['id'];

    protected $casts = ['due_at' => 'datetime', 'completed_at' => 'datetime', 'reminded_at' => 'datetime'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('completed_at');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->pending()->where('due_at', '<', now());
    }

    public function scopeDueToday(Builder $query): Builder
    {
        return $query->pending()->whereBetween('due_at', [today(), today()->endOfDay()]);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->pending()->where('due_at', '>', today()->endOfDay());
    }

    /** Follow-ups of leads the user may see. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('lead', function (Builder $q) use ($user) {
            $q->visibleTo($user);
        });
    }

    public function isOverdue(): bool
    {
        return !$this->completed_at && $this->due_at && $this->due_at->isPast();
    }
}
