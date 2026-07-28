<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $sqlFile = database_path('views/views.sql');

        if (file_exists($sqlFile)) {
            DB::unprepared(file_get_contents($sqlFile));
            $output = new \Symfony\Component\Console\Output\ConsoleOutput;
            $output->writeln('<info>Views created successfully.</info>');
        } else {
            $output = new \Symfony\Component\Console\Output\ConsoleOutput;
            $output->writeln('<error>views.sql file not found.</error>');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $sqlFile = database_path('views/views_rollback.sql');

        if (file_exists($sqlFile)) {
            DB::unprepared(file_get_contents($sqlFile));
            $output = new \Symfony\Component\Console\Output\ConsoleOutput;
            $output->writeln('<info>Views dropped successfully.</info>');
        } else {
            $output = new \Symfony\Component\Console\Output\ConsoleOutput;
            $output->writeln('<error>views_rollback.sql file not found.</error>');
        }
    }
};
