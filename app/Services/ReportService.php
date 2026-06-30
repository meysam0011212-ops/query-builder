<?php

namespace App\Services;

use App\Models\Report;

class ReportService
{
    public function __construct(protected Report $report)
    {
    }

    public function listByUser(string $id): \Illuminate\Database\Eloquent\Collection
    {
        return $this->report->query()
            ->where('user_id', $id)
            ->orderBy('id', 'desc')
            ->get()
        ;
    }

    public function show(string $id): Report
    {
        return $this->report->query()->findOrFail($id);
    }
}
