<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Webinar extends Model
{
    protected $guarded = [];

    public function registrations(): HasMany
    {
        return $this->hasMany(WebinarRegistration::class);
    }
}
