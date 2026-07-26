<?php

namespace App\Http\Controllers;

use App\Enum\ReportStatusEnum;
use App\Http\Requests\QueryRequest;
use App\Http\Resources\ReportResource;
use App\Models\ReportDownload;
use App\Services\QueryBuilderService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private int $limitation_time_for_export;

    public function __construct(
        private readonly QueryBuilderService $service,
        private readonly ReportService $reportService,
    ) {
        $this->limitation_time_for_export = config('app.limitation_time_for_export', 10);
    }

    public function list(Request $request): AnonymousResourceCollection
    {
        return ReportResource::collection($this->reportService->all());
    }

    public function download(string $id): JsonResponse|BinaryFileResponse
    {
        $report = $this->reportService->show($id);

        Log::debug('$report', $report->toArray());

        if ($report->status === ReportStatusEnum::PENDING || $report->status === ReportStatusEnum::PROCESSING) {
            return response()->json([
                'message' => 'Report has not been completed yet',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } elseif ($report->status === ReportStatusEnum::FAILED) {
            return response()->json([
                'message' => 'Report has failed',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $rd = ReportDownload::query()->create([
            'report_id' => $report->id,
            'user_id'   => Auth::id(),
        ]);

        Log::debug('rd', [$rd]);

        return response()->download($report->file_path);
    }

    public function show(string $id): ReportResource
    {
        return ReportResource::make($this->reportService->show($id));
    }

    public function generate(QueryRequest $request): JsonResponse
    {
        $queryId = $request->input('query_id');
        if (!$queryId) {
            return response()->json([
                'message' => 'Please save or load a query first',
            ], 422);
        }

        $key = "report:{$request->user()->id}-$queryId";
        $limiter = RateLimiter::attempt($key, 1, function () {
            return $this->limitation_time_for_export;
        });

        if (!$limiter) {
            return response()->json([
                'message' => 'You already have a pending report for this query. Please wait and try again.',
            ], 429);
        }

        $report = $this->service->export($request->input('query'), $request->user()->id, (int) $queryId);

        return response()->json([
            'message' => 'Report request created successfully',
            'data'    => [
                'id'         => $report->id,
                'query'      => $report->query,
                'created_at' => $report->created_at->toIso8601String(),
                'user_name'  => $report->user?->name,
                'status'     => $report->status,
            ],
        ]);
    }
}
