<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Support\Arr;

/** Records who created, changed or deleted a record in the admin. */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(function ($model) {
            ActivityLog::record('created', $model);
        });
        static::updated(function ($model) {
            $changed = Arr::except($model->getChanges(), ['updated_at', 'password', 'remember_token', 'last_login_at']);
            if ($changed) {
                ActivityLog::record('updated', $model, null, ['fields' => array_keys($changed)]);
            }
        });
        static::deleted(function ($model) {
            ActivityLog::record('deleted', $model);
        });
    }

    public function activityLabel(): string
    {
        return class_basename($this) . ' "' . ($this->title ?? $this->name ?? $this->label ?? '#' . $this->getKey()) . '"';
    }
}
