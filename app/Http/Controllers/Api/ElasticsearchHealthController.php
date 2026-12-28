<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Elasticsearch\ElasticsearchHealthService;
use Illuminate\Http\JsonResponse;

class ElasticsearchHealthController extends Controller
{
    public function __invoke(ElasticsearchHealthService $healthService): JsonResponse
    {
        $report = $healthService->check();
        $statusCode = $report['status'] === 'down' ? 503 : 200;

        return response()->json($report, $statusCode);
    }
}
