<?php

namespace App\Jobs;

use App\Enum\ReportStatusEnum;
use App\Models\Report;
use App\Services\QueryBuilderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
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
     */
    public function handle(): void
    {
        $this->report->update([
            'status' => ReportStatusEnum::PROCESSING,
            'started_at' => now(),
        ]);

        // TODO: raise a broadcast to inform the user, the process as been began
        $filenameWithoutExtension = 'report_'. now()->format('Ymd_His');
        $path = storage_path('app/tmp/' . $filenameWithoutExtension);
        $extension = 'xlsx';
        $excelPath = $path.'.'.$extension;

        Log::info('$excelPath '.$excelPath);

        $rows = $this->service->exportRows($this->report->query);

        $report = $this->report;

        (new FastExcel($rows))->export($excelPath, function ($row) use ($report) {
//            Log::info('$saveProcessedRecords', ['x' => $row['x']]);
            if ($row['x'] % 100 === 0) {
                $report->update([
                    'processed_records' => $row['x'],
                ]);
            }
        });

        $fileSize = filesize($excelPath);

        Log::info('$fileSize '.$fileSize);

        if ($this->mb($fileSize) > 20) {
            $extension = 'zip';

            $zip = new ZipArchive();

            $zipPath = $path.'.'.$extension;

            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {

                $zip->addFile($excelPath, basename($excelPath));

                $fileSize = filesize($zipPath);

                $zip->close();
            }
        }

        $this->report->update([
            'status' => ReportStatusEnum::COMPLETED,
            'completed_at' => now(),
            'filename' => $filenameWithoutExtension. '.'.$extension,
            'file_path' => $path. '.'.$extension,
            'file_size' => $fileSize,
        ]);
    }

    private function mb(int $fileSize): int
    {
        return round($fileSize/1024/1024, 2);
    }
}
