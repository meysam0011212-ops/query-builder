<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property-read int $id
 * @property-read int $user_id
 * @property-read User $user
 * @property-read string $title
 * @property-read array $query
 * @property-read Carbon $created_at
 * @property-read Carbon $updated_at
 * @property array<array-key, mixed>|null $sources
 * @property array<array-key, mixed>|null $metadata
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query whereMetadata($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query whereQuery($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query whereSources($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Query whereUserId($value)
 * @mixin \Eloquent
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

    /**
     * @return BelongsTo<User, static>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
