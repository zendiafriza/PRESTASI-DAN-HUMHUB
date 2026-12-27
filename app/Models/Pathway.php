<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pathway extends Model
{
    protected $guarded = [];

    public function steps(): HasMany
    {
        return $this->hasMany(PathwayStep::class)->orderBy('sort_order');
    }
}
