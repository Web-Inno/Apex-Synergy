<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class NrcController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'regions' => config('myanmarnrc.regions', []),
            'types' => config('myanmarnrc.types', []),
        ]);
    }
}
