<?php

namespace App\Console\Commands;

use App\Events\ReportEvent;
use App\Models\Report;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:push-test-event {report_id}')]
#[Description('Command description')]
class PushTestEvent extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $report = Report::query()->findOrFail($this->argument('report_id'));
        event(new ReportEvent($report->asDTO()));

        $this->info("Test event pushed for report: {$report->id}! payload:". json_encode($report->asDTO()->toArray()));
    }
}
