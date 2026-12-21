<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly AdminDashboardService $dashboard) {}

    public function show(Request $request): Response|View|JsonResponse
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.dashboard');
        }

        return response()->json([
            'data' => $this->dashboard->summary(),
            'meta' => [
                'generated_at' => now()->toIso8601String(),
            ],
        ]);
    }
}
