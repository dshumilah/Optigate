<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessAuditLog extends Model
{
    use HasFactory;

    protected $table = 'access_audit_log';

    protected $fillable = [
        'actor_id',
        'actor_name',
        'action',
        'target',
        'before',
        'after',
        'ip',
    ];

    protected $casts = [
        'before' => 'array',
        'after' => 'array',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function log(?User $actor, string $action, ?string $target, $before = null, $after = null, ?string $ip = null)
    {
        return self::create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor ? "{$actor->name} ({$actor->role})" : 'SYSTEM',
            'action' => $action,
            'target' => $target,
            'before' => $before,
            'after' => $after,
            'ip' => $ip ?? request()?->ip() ?? '127.0.0.1',
        ]);
    }
}
