<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

//#[Signature('app:generate-export-test-data')]
//#[Description('Generate large export test dataset')]
class GenerateExportTestData extends Command
{
    protected $signature = '
        export-test:generate
        {rows=500000}
        {--payload=0}
    ';

    protected $description = 'Generate large export test dataset';

    public function handle(): int
    {
        $totalRows = (int) $this->argument('rows');

        // payload size in characters
        $payloadSize = (int) $this->option('payload');

        $chunkSize = 5000;

        $this->info("Generating {$totalRows} rows...");

        for ($i = 0; $i < $totalRows; $i += $chunkSize) {

            $rows = [];

            $limit = min($chunkSize, $totalRows - $i);

            for ($j = 0; $j < $limit; $j++) {

                $rows[] = [
                    'name'        => fake()->name(),
                    'email'       => fake()->unique()->safeEmail(),
                    'description' => fake()->sentence(20),

                    'payload' => $payloadSize > 0
                        ? Str::random($payloadSize)
                        : null,

                    'created_at' => now(),
                ];
            }

            DB::connection('mysql2')->table('export_test_data')->insert($rows);

            $this->info(
                'Inserted: ' .
                number_format(min($i + $chunkSize, $totalRows))
            );
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
