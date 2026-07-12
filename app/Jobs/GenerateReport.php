<?php

namespace App\Jobs;

use App\Enum\ReportStatusEnum;
use App\Events\ReportEvent;
use App\Models\Report;
use App\Services\QueryBuilderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use OpenSpout\Common\Exception\InvalidArgumentException;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Common\Exception\UnsupportedTypeException;
use OpenSpout\Writer\Exception\WriterNotOpenedException;
use Rap2hpoutre\FastExcel\FastExcel;
use ZipArchive;

class GenerateReport implements ShouldQueue
{
    use Queueable;

    private Report $report;
    private QueryBuilderService $service;

    /**
     * Create a new job instance.
     */
    public function __construct(Report $report)
    {
        $this->report = $report;
        $this->service = app(QueryBuilderService::class);
    }

    /**
     * Execute the job.
     * @throws \Exception
     */
    public function handle(): void
    {
        try {
            $this->report->update([
                'status' => ReportStatusEnum::PROCESSING,
                'started_at' => now(),
            ]);
            event(new ReportEvent($this->report->asDTO()));

            $filenameWithoutExtension = 'report_' . uniqid() . '_' . now()->format('Ymd_His');
            $path = storage_path('app/tmp/' . $filenameWithoutExtension);

            $extension = 'xlsx';
            $excelPath = $path . '.' . $extension;

//            Log::info('$excelPath ' . $excelPath);

            $rows = $this->service->exportRows($this->report->query, $this->report);

//            Log::info('$rows: ' . json_encode($rows));

            (new FastExcel($rows))->export($excelPath);

            $fileSize = filesize($excelPath);

//            Log::info('$fileSize ', [$fileSize, $this->mb($fileSize)]);

//            if ($this->mb($fileSize) >= 1) {
//                $extension = 'zip';
//
//                $zip = new ZipArchive();
//
//                $zipPath = $path . '.' . $extension;
//
//                Log::info('$zipPath ' . $zipPath);
//
//                if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
//
//                    Log::info('CreateZIP ' . $zipPath);
//
//                    $zip->addFile($excelPath, basename($excelPath));
//
//                    $zip->close();
//
//                    clearstatcache(true, $zipPath);
//
//                    $fileSize = filesize($zipPath);
//                }
//            }

            $this->report->update([
                'status' => ReportStatusEnum::COMPLETED,
                'completed_at' => now(),
                'processed_records' => $this->report->total_records,
                'filename' => $filenameWithoutExtension . '.' . $extension,
                'file_path' => $path . '.' . $extension,
                'file_size' => $fileSize,
            ]);

            event(new ReportEvent($this->report->asDTO()));

        } catch (\Throwable $e) {
            report($e);

            $this->report->update([
                'status' => ReportStatusEnum::FAILED,
                'error_message' => $e->getMessage(),
            ]);
            event(new ReportEvent($this->report->asDTO()));

            throw new \Exception($e->getMessage(), $e->getCode(),  $e);
        }
    }

    private function mb(int $fileSize): int
    {
        return round($fileSize/1024/1024, 2);
    }
}
