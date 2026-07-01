<?php

namespace App\Http\Controllers;

use App\Events\MyEvent;
use App\Events\ReportEvent;
use App\Http\Requests\QueryRequest;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Services\QueryBuilderService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use function Pest\Laravel\json;

class ReportController extends Controller
{
    public function __construct(
        private readonly QueryBuilderService $service,
        private readonly ReportService $reportService,
    )
    {
    }

    // this is just for testing notification and it's temporary
    public function notify(string $id)
    {
//        event(new MyEvent('hello world'));
        $report = Report::query()->findOrFail($id);
        event(new ReportEvent($report->asDTO()));

        return response()->json([
            'result' => 'ok',
        ]);
    }

    public function list(Request $request)
    {
        return ReportResource::collection($this->reportService->all());
    }

    public function download(string $id)
    {
        $report = $this->reportService->show($id);

        return response()->download($report->file_path);
    }

    public function show(string $id)
    {
        return ReportResource::make($this->reportService->show($id));
    }

    public function generate(QueryRequest $request): JsonResponse
    {
        try {
            $queryId = $request->input('query_id');
            if (!$queryId) {
                return response()->json([
                    'message' => 'ابتدا کوئری را ذخیره یا بارگذاری کنید',
                ], 422);
            }

            $report = $this->service->export($request->input('query'), $request->user()->id, (int) $queryId);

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
