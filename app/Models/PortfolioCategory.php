<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortfolioCategory extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    public function projects(): HasMany
    {
        return $this->hasMany(PortfolioProject::class);
    }
}
