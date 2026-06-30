<?php

namespace App\Services;

use App\Models\Report;

class ReportService
{
    public function __construct(protected Report $report)
    {
    }

    public function show(string $id): Report
    {
        return $this->report->query()->findOrFail($id);
    }
}
