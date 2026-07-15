<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueryRequest;
use App\Http\Requests\SaveQueryRequest;
use App\Services\QueryBuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

use Rap2hpoutre\FastExcel\FastExcel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QueryBuilderController extends Controller
{
    public function __construct(private readonly QueryBuilderService $service)
    {
    }

    // -------------------------------------------------------------------------
    // POST /api/query-builder/save
    // -------------------------------------------------------------------------

    public function save(SaveQueryRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $query = $this->service->save($validated, $request->user()->id, $validated['query_id'] ?? null);

            return response()->json([
                'message' => 'کوئری با موفقیت ذخیره شد',
                'data'    => [
                    'id'         => $query->id,
                    'title'      => $query->title,
                    'query'      => $query->query,
                    'created_at' => $query->created_at?->toIso8601String(),
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'message' => 'خطا در ذخیره کوئری',
            ], 500);
        }
    }

    // -------------------------------------------------------------------------
    // PUT /api/query-builder/saved/{id}/title
    // -------------------------------------------------------------------------

    public function updateTitle(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        try {
            $query = $this->service->updateTitle($request->user()->id, $id, $request->input('title'));

            return response()->json([
                'message' => 'Query title updated',
                'data'    => [
                    'id'    => $query->id,
                    'title' => $query->title,
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'message' => 'Error updating query title',
            ], 500);
        }
    }

    // -------------------------------------------------------------------------
    // DELETE /api/query-builder/saved/{id}
    // -------------------------------------------------------------------------

    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $this->service->deleteQuery($request->user()->id, $id);

            return response()->json([
                'message' => 'Query deleted',
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'message' => 'Error deleting query',
            ], 500);
        }
    }

    // -------------------------------------------------------------------------
    // GET /api/query-builder/saved
    // -------------------------------------------------------------------------

    public function saved(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->service->getSavedQueries(),
        ]);
    }

    public function searchSaved(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('query', ''));

        return response()->json([
            'data' => $this->service->searchSavedQueries($request->user()->id, $term),
        ]);
    }

    // -------------------------------------------------------------------------
    // GET /api/query-builder/sources
    // -------------------------------------------------------------------------

    public function sources(): JsonResponse
    {
        return response()->json([
            'sources'  => $this->service->getAvailableSources(),
            'metadata' => $this->service->getMetadata(),
        ]);
    }

    // -------------------------------------------------------------------------
    // POST /api/query-builder/execute
    // -------------------------------------------------------------------------

    public function execute(QueryRequest $request): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('per_page', $this->service->getDefaultPerPage());

        try {
            $result = $this->service->execute($request->input('query'), $page, $perPage);

            $lastPage = max(1, (int) ceil($result['total'] / max(1, $perPage)));

            return response()->json([
                'data'      => $result['rows'],
                'total'     => $result['total'],
                'page'      => $page,
                'per_page'  => $perPage,
                'last_page' => $lastPage,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'خطا در اجرای کوئری.'], 500);
        }
    }

    // -------------------------------------------------------------------------
    // POST /api/query-builder/export
    // -------------------------------------------------------------------------

    public function export(QueryRequest $request): BinaryFileResponse|JsonResponse
    {
//        $page = max(1, (int) $request->input('page', 1));
//        $perPage = (int) $request->input('per_page', $this->service->getDefaultPerPage());

        try {
//            $rows = $this->service->execute($request->input('query'));
            $rows = $this->service->countResults($request->input('query'));
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'خطا در اجرای کوئری.'], 500);
        }

        if (empty($rows)) {
            return response()->json(['message' => 'داده‌ای برای خروجی وجود ندارد.'], 422);
        }

        return $this->buildExcelResponse($request);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function validateDsl(Request $request): \Illuminate\Validation\Validator
    {
        return Validator::make($request->all(), [
            'query'              => ['required', 'array'],
            'query.from'         => ['required', 'string'],
            'query.select'       => ['sometimes', 'array'],
            'query.select.*.source' => ['required_with:query.select', 'string'],
            'query.select.*.column' => ['required_with:query.select', 'string'],
            'query.joins'        => ['sometimes', 'array'],
            'query.conditions'   => ['sometimes', 'array'],
            'query.order_by'     => ['sometimes', 'array'],
        ]);
    }

    private function buildExcelResponse(Request $request): BinaryFileResponse
    {
        $filename = 'query_result_' . now()->format('Ymd_His') . '.xlsx';

        $path = storage_path('app/tmp/' . $filename);

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        Log::info('Start export');

        $start = microtime(true);

        register_shutdown_function(function () use ($start) {
            Log::info('Export finished', [
                'duration' => round(microtime(true) - $start, 2),
                'peak_memory_mb' => round(memory_get_peak_usage(true)/1024/1024, 2),
            ]);
        });

        $rows = $this->service->exportRows($request->input('query'));

        (new FastExcel($rows))->export($path);

        Log::info('Export file generated', [
            'seconds' => round(microtime(true) - $start, 2),
        ]);
        Log::info('File size', [
            'mb' => round(filesize($path) / 1024 / 1024, 2),
        ]);

        return response()->download($path)->deleteFileAfterSend();
    }

    private function buildExcelResponse2(array &$rows): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        // Header row
        $headers = array_keys((array)$rows[0]);
        foreach ($headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);

            $sheet->setCellValue($column . '1', $header);

            $sheet->getStyle($column . '1')
                ->getFont()
                ->setBold(true);

            $sheet->getColumnDimension($column)
                ->setWidth(max(strlen($header), 15));
        }

        // Data rows
        foreach ($rows as $rowIndex => $row) {
            foreach (array_values((array)$row) as $colIndex => $value) {
                $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1) . ($rowIndex + 2);
                $sheet->setCellValue($cell, $value);
            }
        }

        // Auto-size columns
        foreach (range(1, count($headers)) as $colIndex) {
            $sheet->getColumnDimensionByColumn($colIndex)->setAutoSize(true);
        }

        $writer   = new Xlsx($spreadsheet);
        $filename = 'query_result_' . now()->format('Ymd_His') . '.xlsx';

        Log::info('After spreadsheet', [
            'memory' => memory_get_usage(true)
        ]);

        return response()->streamDownload(
            function () use ($writer, $spreadsheet) {
                $writer->save('php://output');

                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);

                gc_collect_cycles();
            },
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}
