<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['changes' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, ?Model $subject = null, ?string $description = null, ?array $changes = null): void
    {
        // Seeders and visitors are not admin activity.
        if (!auth()->check()) {
            return;
        }
        $label = $subject && method_exists($subject, 'activityLabel') ? $subject->activityLabel() : '';
        static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject ? $subject->getKey() : null,
            'description' => Str::limit($description ?: ucfirst($action) . ' ' . $label, 490),
            'changes' => $changes,
            'ip_address' => request()->ip(),
        ]);
    }
}
