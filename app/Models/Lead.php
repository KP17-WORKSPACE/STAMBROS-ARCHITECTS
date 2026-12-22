<?php

namespace App\Models;

use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'qualified' => 'Qualified',
        'meeting_scheduled' => 'Meeting scheduled',
        'site_visit_scheduled' => 'Site visit scheduled',
        'proposal_sent' => 'Proposal sent',
        'negotiation' => 'Negotiation',
        'won' => 'Won',
        'lost' => 'Lost',
    ];

    public const PRIORITIES = ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'];

    public const CATEGORIES = ['Residential', 'Commercial / Hospitality', 'Interior project', 'Other'];

    public const ACTIVITY_TYPES = ['note' => 'Note', 'call' => 'Call', 'email' => 'Email', 'whatsapp' => 'WhatsApp', 'meeting' => 'Meeting'];

    protected $guarded = ['id'];

    protected $casts = [
        'first_touch' => 'array',
        'last_touch' => 'array',
        'first_contacted_at' => 'datetime',
        'closed_at' => 'datetime',
        'project_area' => 'float',
        'assigned_to' => 'integer',
        'duplicate_of_id' => 'integer',
        'client_id' => 'integer',
    ];

    protected static function booted()
    {
        static::saving(function (self $lead) {
            $lead->phone_key = Phone::key($lead->phone);
        });
        static::created(function (self $lead) {
            $lead->forceFill(['reference' => 'L-' . str_pad($lead->id, 5, '0', STR_PAD_LEFT)])->saveQuietly();
        });
    }

    public function activityLabel(): string
    {
        return 'Lead ' . $this->reference;
    }

    /** Leads the user may see: all of them, or their own plus unassigned ones. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can('leads.view_all')) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('assigned_to', $user->id)->orWhereNull('assigned_to');
        });
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class, 'lead_source_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id');
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest()->latest('id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(LeadStatusHistory::class)->latest('id');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class)->orderBy('due_at');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable')->latest();
    }
}
