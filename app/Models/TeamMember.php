<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'social_links' => 'array',
        'is_active' => 'boolean',
    ];
}
