<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ActivityLogger
{
    /**
     * Catat log aktivitas (wrapper ringkas untuk ActivityLog::record).
     */
    public static function log(
        string $action,
        string $description,
        ?array $before = null,
        ?array $after  = null
    ): ActivityLog {
        $user = Auth::user();

        return ActivityLog::create([
            'user_id'     => $user?->id,
            'actor_name'  => $user?->name ?? 'System',
            'actor_role'  => $user?->role?->name ?? '-',
            'tenant_id'   => $user?->tenant_id,
            'action'      => strtoupper($action),
            'description' => $description,
            'before'      => $before,
            'after'       => $after,
            'ip_address'  => Request::ip(),
            'user_agent'  => Request::userAgent(),
        ]);
    }
}
