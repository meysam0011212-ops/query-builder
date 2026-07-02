<?php

namespace App\Http\Controllers;

use App\Enum\ReportStatusEnum;
use App\Events\MyEvent;
use App\Events\ReportEvent;
use App\Http\Requests\QueryRequest;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Models\ReportDownload;
use App\Services\QueryBuilderService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private int $limitation_time_for_export;

    public function __construct(
        private readonly QueryBuilderService $service,
        private readonly ReportService $reportService,
    )
    {
        $this->limitation_time_for_export = config('app.limitation_time_for_export', 10);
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

        Log::debug('$report', $report->toArray());

        if ($report->status === ReportStatusEnum::PENDING || ReportStatusEnum::PROCESSING === $report->status ) {
            return response()->json([
                'message' => 'گزارش هنوز تکمیل نشده است.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } elseif ($report->status === ReportStatusEnum::FAILED) {
            return response()->json([
                'message' => 'گزارش با خطا مواجه شده است.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $rd = ReportDownload::query()->create([
            'report_id' => $report->id,
            'user_id' => auth()->id(),
        ]);

        Log::debug('rd', [$rd]);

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

            $key = "report:{$request->user()->id}-$queryId";
            $limiter = RateLimiter::attempt($key, 1, function () {
                return $this->limitation_time_for_export; // 1 request per minute
            });

            if (!$limiter) {
                return response()->json([
                    'message' => 'شما در حال حاضر یک درخواست ثبت گزارش برای این کوئری دارید. لطفاً کمی صبر کنید و دوباره تلاش کنید.',
                ], 429);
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
