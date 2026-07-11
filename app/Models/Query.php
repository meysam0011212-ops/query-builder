<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read int $id
 */
class Query extends Model
{
    protected $table = 'queries';

    protected $fillable = [
        'user_id',
        'title',
        'sources',
        'metadata',
        'query',
    ];

    protected function casts(): array
    {
        return [
            'sources' => 'array',
            'metadata' => 'array',
            'query' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
