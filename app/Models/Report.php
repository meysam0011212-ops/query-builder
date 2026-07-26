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
 * @property-read string $file_path
 * @property-read ?int $total_records
 * @property ?int $processed_records
 * @property-read Carbon $created_at
 * @property-read array $query
 * @property int $query_id
 * @property string|null $query_string
 * @property string|null $filename
 * @property int|null $file_size
 * @property string|null $error_message
 * @property array<array-key, mixed>|null $metadata
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ReportDownload> $downloads
 * @property-read int|null $downloads_count
 * @property-read \App\Models\Query $q
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereCompletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereErrorMessage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereFilePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereFileSize($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereFilename($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereMetadata($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereProcessedRecords($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereQuery($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereQueryId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereQueryString($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereStartedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereTotalRecords($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Report whereUserId($value)
 * @mixin \Eloquent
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
        return ReportData::from(array_merge($this->toArray(), [
            'user_name' => $this->user?->name,
        ]));
    }
}
