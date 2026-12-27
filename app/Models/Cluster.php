<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cluster extends Model
{
    protected $guarded = [];

    public function threads(): HasMany
    {
        return $this->hasMany(ClusterThread::class);
    }
}
