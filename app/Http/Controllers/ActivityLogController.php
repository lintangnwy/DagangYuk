<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ActivityLog::with(['user:id,name', 'tenant:id,name'])
            ->latest();

        // Filter berdasarkan role
        if ($request->filled('role')) {
            $query->where('actor_role', $request->role);
        }

        // Filter berdasarkan action
        if ($request->filled('action')) {
            $query->where('action', strtoupper($request->action));
        }

        // Filter berdasarkan tenant
        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        // Filter tanggal
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Search
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('description', 'ilike', '%' . $request->search . '%')
                  ->orWhere('actor_name', 'ilike', '%' . $request->search . '%');
            });
        }

        $logs = $query->paginate(50);

        return response()->json($logs);
    }
}
