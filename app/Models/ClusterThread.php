<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClusterThread extends Model
{
    protected $guarded = [];

    public function cluster(): BelongsTo
    {
        return $this->belongsTo(Cluster::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ThreadReply::class, 'thread_id')->orderBy('id');
    }
}
