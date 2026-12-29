<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id', 'actor_name', 'actor_role', 'tenant_id',
        'action', 'model', 'model_id', 'description',
        'before', 'after', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'before' => 'array',
        'after'  => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Catat aktivitas dengan mudah dari mana saja.
     */
    public static function record(
        string $action,
        string $description,
        ?Model $subject = null,
        ?array $before  = null,
        ?array $after   = null
    ): self {
        $user = Auth::user();

        return self::create([
            'user_id'     => $user?->id,
            'actor_name'  => $user?->name ?? 'System',
            'actor_role'  => $user?->role?->name ?? '-',
            'tenant_id'   => $user?->tenant_id,
            'action'      => strtoupper($action),
            'model'       => $subject ? get_class($subject) : null,
            'model_id'    => $subject?->getKey(),
            'description' => $description,
            'before'      => $before,
            'after'       => $after,
            'ip_address'  => Request::ip(),
            'user_agent'  => Request::userAgent(),
        ]);
    }
}
