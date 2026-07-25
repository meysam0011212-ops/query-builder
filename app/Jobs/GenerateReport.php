<?php

namespace App\Jobs;

use App\Enum\ReportStatusEnum;
use App\Events\PendingReportsCountEvent;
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

    public mixed $timeout;

    /**
     * Create a new job instance.
     */
    public function __construct(Report $report)
    {
        $this->report = $report;
        $this->service = app(QueryBuilderService::class);
        $this->timeout = config('query_builder.job_timeout', 90);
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

            $rows = $this->service->exportRows($this->report->query, $this->report);

            (new FastExcel($rows))->export($excelPath);

            $fileSize = filesize($excelPath);

            $this->report->update([
                'status' => ReportStatusEnum::COMPLETED,
                'completed_at' => now(),
                'processed_records' => $this->report->total_records,
                'filename' => $filenameWithoutExtension . '.' . $extension,
                'file_path' => $path . '.' . $extension,
                'file_size' => $fileSize,
            ]);

            event(new ReportEvent($this->report->asDTO()));

            $pendingCount = Report::query()
                ->where([
                    ['status', '=', ReportStatusEnum::PENDING],
                ])
                ->count();

            event(new PendingReportsCountEvent($this->report->user_id, $pendingCount));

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

    public function failed(\Throwable $e): void
    {
        $this->report->refresh();

        if ($this->report->status === ReportStatusEnum::PENDING || $this->report->status === ReportStatusEnum::PROCESSING) {
            $this->report->update([
                'status' => ReportStatusEnum::FAILED,
                'error_message' => $e->getMessage(),
            ]);
            event(new ReportEvent($this->report->asDTO()));

            $pendingCount = Report::query()
                ->where('status', ReportStatusEnum::PENDING)
                ->count();

            event(new PendingReportsCountEvent($this->report->user_id, $pendingCount));
        }
    }
}
