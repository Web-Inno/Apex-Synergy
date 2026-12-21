<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.audit-logs.index');
        }

        $module = $request->query('module');

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->when($module, fn ($q) => $q->where('module', $module))
            ->latest('created_at')
            ->paginate(25);

        $data = collect($logs->items())->map(function (AuditLog $log): array {
            $arr = $log->toArray();
            $arr['old_values'] = $this->redact($arr['old_values'] ?? null);
            $arr['new_values'] = $this->redact($arr['new_values'] ?? null);

            return $arr;
        })->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $logs->currentPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    private function redact(mixed $values): mixed
    {
        if (! is_array($values)) {
            return $values;
        }

        $sensitiveKeys = [
            'password',
            'password_hash',
            'remember_token',
            'token',
            'secret',
            'api_key',
            'nrc_number',
            'identity_document',
            'license_document',
        ];

        $result = [];
        foreach ($values as $key => $val) {
            if (in_array(strtolower((string) $key), $sensitiveKeys, true)) {
                $result[$key] = '[REDACTED]';
            } elseif (is_array($val)) {
                $result[$key] = $this->redact($val);
            } else {
                $result[$key] = $val;
            }
        }

        return $result;
    }
}
