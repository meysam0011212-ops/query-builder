<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueryRequest;
use App\Http\Requests\SaveQueryRequest;
use App\Http\Requests\SuggestedValuesRequest;
use App\Services\QueryBuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Rap2hpoutre\FastExcel\FastExcel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QueryBuilderController extends Controller
{
    public function __construct(private readonly QueryBuilderService $service)
    {
    }

    public function save(SaveQueryRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $query = $this->service->save($validated, $request->user()->id, $validated['query_id'] ?? null);

        return response()->json([
            'message' => 'Query saved successfully',
            'data'    => [
                'id'         => $query->id,
                'title'      => $query->title,
                'query'      => $query->query,
                'created_at' => $query->created_at->toIso8601String(),
            ],
        ]);
    }

    public function updateTitle(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        $query = $this->service->updateTitle($request->user()->id, $id, $request->input('title'));

        return response()->json([
            'message' => 'Query title updated',
            'data'    => [
                'id'    => $query->id,
                'title' => $query->title,
            ],
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->deleteQuery($request->user()->id, $id);

        return response()->json([
            'message' => 'Query deleted',
        ]);
    }

    public function saved(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->service->getSavedQueries(),
        ]);
    }

    public function searchSaved(Request $request): JsonResponse
    {
        $query = $request->query('query', '');
        $term = trim((is_string($query) ? $query : ''));

        return response()->json([
            'data' => $this->service->searchSavedQueries($request->user()->id, $term),
        ]);
    }

    public function sources(): JsonResponse
    {
        return response()->json([
            'sources'  => $this->service->getAvailableSources(),
            'metadata' => $this->service->getMetadata(),
        ]);
    }

    public function suggestedValues(SuggestedValuesRequest $request): JsonResponse
    {
        $result = $this->service->columnValues(
            $request->input('source'),
            $request->input('column'),
            $request->input('search'),
            $request->integer('limit', 50),
            $request->integer('page', 1),
            $request->input('filters', []),
        );

        return response()->json($result);
    }

    public function execute(QueryRequest $request): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('per_page', $this->service->getDefaultPerPage());

        $result = $this->service->execute($request->input('query'), $page, $perPage);
        $lastPage = max(1, (int) ceil($result['total'] / max(1, $perPage)));

        return response()->json([
            'data'      => $result['rows'],
            'total'     => $result['total'],
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => $lastPage,
            'raw_sql'   => $result['raw_sql'],
        ]);
    }

    public function export(QueryRequest $request): BinaryFileResponse|JsonResponse
    {
        $rows = $this->service->countResults($request->input('query'));

        if (empty($rows)) {
            return response()->json(['message' => 'No data available for export'], 422);
        }

        return $this->buildExcelResponse($request);
    }

    private function buildExcelResponse(Request $request): BinaryFileResponse
    {
        $filename = 'query_result_' . now()->format('Ymd_His') . '.xlsx';
        $path = storage_path('app/tmp/' . $filename);

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        Log::info('Start export');
        $start = microtime(true);

        register_shutdown_function(function () use ($start) {
            Log::info('Export finished', [
                'duration'       => round(microtime(true) - $start, 2),
                'peak_memory_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            ]);
        });

        $rows = $this->service->exportRows($request->input('query'));
        (new FastExcel($rows))->export($path);

        Log::info('Export file generated', ['seconds' => round(microtime(true) - $start, 2)]);
        Log::info('File size', ['mb' => round(filesize($path) / 1024 / 1024, 2)]);

        return response()->download($path)->deleteFileAfterSend();
    }
}
