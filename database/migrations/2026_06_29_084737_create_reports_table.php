<?php

use App\Enum\ReportStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('query_id')->constrained();
            $table->text('query_string')->nullable();
            $table->string('filename')->nullable();
            $table->enum('status', ReportStatusEnum::cases())->default(ReportStatusEnum::PENDING);
            $table->integer('total_records')->nullable();
            $table->integer('processed_records')->default(0);
            $table->string('file_path')->nullable();
            $table->integer('file_size')->nullable();
            $table->text('error_message')->nullable();
            $table->json('query')->nullable(); // query snapshot
            $table->json('metadata')->nullable(); // For future columns
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
