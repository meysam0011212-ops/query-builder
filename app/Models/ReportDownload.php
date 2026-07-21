<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $report_id
 * @property int $user_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Report|null $report
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReportDownload newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReportDownload newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReportDownload query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReportDownload whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReportDownload whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReportDownload whereReportId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReportDownload whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReportDownload whereUserId($value)
 * @mixin \Eloquent
 */
class ReportDownload extends Model
{
    protected $fillable = [
        'report_id',
        'user_id',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
