<?php

namespace App\Models;

use App\DTOs\ReportData;
use App\Enum\ReportStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property-read int $id
 * @property-read int $user_id
 * @property-read ReportStatusEnum $status
 * @property-read  string $file_path
 * @property-read  ?int $total_records
 * @property  ?int $processed_records
 * @property-read Carbon $created_at
 * @property-read array $query
 */
class Report extends Model
{
    protected $fillable = [
        'user_id',
        'query_id',
        'query_string',
        'filename',
        'status',
        'total_records',
        'processed_records',
        'file_path',
        'file_size',
        'error_message',
        'query',
        'metadata',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'status' => ReportStatusEnum::class,
        'query' => 'array',
        'metadata' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function q(): BelongsTo
    {
        return $this->belongsTo(Query::class, 'query_id', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(ReportDownload::class);
    }

    public function asDTO(): ReportData
    {
        return ReportData::from($this->toArray());
    }
}
