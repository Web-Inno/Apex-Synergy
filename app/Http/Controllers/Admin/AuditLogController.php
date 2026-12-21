<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $module = $request->query('module');

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->when($module, fn ($q) => $q->where('module', $module))
            ->latest('created_at')
            ->paginate(25);

        return response()->json([
            'data' => $logs->items(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'total' => $logs->total(),
            ],
        ]);
    }
}
