<?php

namespace App\Http\Controllers;

use App\Services\QueryBuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QueryBuilderController extends Controller
{
    public function __construct(private readonly QueryBuilderService $service)
    {
    }

    // -------------------------------------------------------------------------
    // POST /api/query-builder/save
    // -------------------------------------------------------------------------

    public function save(Request $request): JsonResponse
    {
        $validated = $this->validateDsl($request);

        if ($validated->fails()) {
            return response()->json(['errors' => $validated->errors()], 422);
        }

        try {
            $query = $this->service->save($request->input('query'), $request->user()->id);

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
    // GET /api/query-builder/saved
    // -------------------------------------------------------------------------

    public function saved(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->service->getSavedQueries($request->user()->id),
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

    public function execute(Request $request): JsonResponse
    {
        $validated = $this->validateDsl($request);

        if ($validated->fails()) {
            return response()->json(['errors' => $validated->errors()], 422);
        }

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

    public function export(Request $request): StreamedResponse|JsonResponse
    {
        $validated = $this->validateDsl($request);

        if ($validated->fails()) {
            return response()->json(['errors' => $validated->errors()], 422);
        }

        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('per_page', $this->service->getDefaultPerPage());

        try {
            /** @var array{rows: array, total: int} $rows */
            $rows = $this->service->execute($request->input('query'), $page, $perPage);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'خطا در اجرای کوئری.'], 500);
        }

        if (empty($rows) || $rows['total'] === 0) {
            return response()->json(['message' => 'داده‌ای برای خروجی وجود ندارد.'], 422);
        }



        return $this->buildExcelResponse($rows['rows']);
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

    private function buildExcelResponse(array $rows): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        // Header row
        $headers = array_keys($rows[0]);
        foreach ($headers as $colIndex => $header) {
            $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->getFont()->setBold(true);
        }

        // Data rows
        foreach ($rows as $rowIndex => $row) {
            foreach (array_values($row) as $colIndex => $value) {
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

        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}
