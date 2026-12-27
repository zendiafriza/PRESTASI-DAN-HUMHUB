<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = [];

    public static function record(?User $user, string $hub, string $action): self
    {
        return self::create([
            'user_id' => $user?->id,
            'user_label' => $user ? "{$user->name} ({$user->roleLabel()})" : 'Sistem SPARK',
            'hub' => $hub,
            'action' => $action,
        ]);
    }
}
