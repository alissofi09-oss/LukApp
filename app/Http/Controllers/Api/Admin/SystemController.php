<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;

class SystemController extends Controller
{
    public function kpis(AdminService $service): JsonResponse
    {
        return response()->json(['data' => $service->kpis()]);
    }

    public function stats(AdminService $service): JsonResponse
    {
        return response()->json(['data' => $service->globalStats()]);
    }

    public function system(AdminService $service): JsonResponse
    {
        return response()->json(['data' => $service->systemMetrics()]);
    }
}
