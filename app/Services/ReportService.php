<?php

namespace App\Services;

use App\Models\Report;
use Illuminate\Database\Eloquent\Collection;

class ReportService
{
    public function __construct(protected Report $report)
    {
    }

    public function listByUser(string $id): Collection
    {
        return $this->report->query()
            ->where('user_id', $id)
            ->orderBy('id', 'desc')
            ->get()
        ;
    }

    public function all(): Collection
    {
        return $this->report->query()
            ->with(['q', 'user', 'downloads'])
            ->orderBy('id', 'desc')
            ->get()
        ;
    }

    public function show(string $id): Report
    {
        return $this->report->query()->findOrFail($id);
    }
}
