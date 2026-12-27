<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SparkNotification extends Model
{
    protected $table = 'notifications';
    protected $guarded = [];
    protected $casts = ['is_read' => 'boolean'];
}
