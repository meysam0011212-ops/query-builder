<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueryRequest;
use App\Http\Resources\ReportResource;
use App\Services\QueryBuilderService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private readonly QueryBuilderService $service,
        private readonly ReportService $reportService,
    )
    {
    }

    public function show(string $id)
    {
        return ReportResource::make($this->reportService->show($id));
    }

    public function generate(QueryRequest $request): JsonResponse
    {
        try {
            $report = $this->service->export($request->input('query'), $request->user()->id);

            return response()->json([
                'message' => 'درخواست ثبت گزارش با موفقیت ساخته شد',
                'data'    => [
                    'id'         => $report->id,
                    'query'      => $report->query,
                    'created_at' => $report->created_at?->toIso8601String(),
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'message' => 'خطا در درخواست ثبت گزارش',
            ], 500);
        }
    }
}
