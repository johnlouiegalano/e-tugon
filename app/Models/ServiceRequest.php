<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ServiceRequest extends Model
{
    public const ACTIVE_STATUSES = ['Received', 'Assigned', 'In Progress'];

    protected $primaryKey = 'request_id';
    const CREATED_AT = 'submitted_at';
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'resident_id', 'category_id', 'reference_number', 'title',
        'description', 'location', 'contact_number', 'latitude',
        'longitude', 'priority', 'is_offline_sync', 'status',
    ];

    /**
     * Normalize a Purok / Sitio location string for duplicate comparison.
     */
    public static function normalizeLocation(?string $location): string
    {
        if ($location === null) {
            return '';
        }

        $cleaned = preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower(trim($location)));

        return trim(preg_replace('/\s+/', ' ', (string) $cleaned));
    }

    /**
     * Determine whether two location descriptions refer to the same or overlapping area.
     */
    public static function locationsMatch(?string $first, ?string $second): bool
    {
        $normA = self::normalizeLocation($first);
        $normB = self::normalizeLocation($second);

        if ($normA === '' || $normB === '') {
            return false;
        }

        if ($normA === $normB) {
            return true;
        }

        [$shorter, $longer] = mb_strlen($normA) <= mb_strlen($normB)
            ? [$normA, $normB]
            : [$normB, $normA];

        if (mb_strlen($shorter) < 3) {
            return false;
        }

        return preg_match('/(?<![\p{L}\p{N}])' . preg_quote($shorter, '/') . '(?![\p{L}\p{N}])/iu', $longer) === 1;
    }

    /**
     * Scope requests by optional inclusive submitted_at Y-m-d date bounds.
     */
    public function scopeFilterByDateRange(Builder $query, ?string $fromDate, ?string $toDate): Builder
    {
        if (filled($fromDate)) {
            $query->where(
                'submitted_at',
                '>=',
                Carbon::createFromFormat('Y-m-d', $fromDate)->startOfDay()->toDateTimeString()
            );
        }

        if (filled($toDate)) {
            $query->where(
                'submitted_at',
                '<=',
                Carbon::createFromFormat('Y-m-d', $toDate)->endOfDay()->toDateTimeString()
            );
        }

        return $query;
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resident_id', 'id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(StatusHistory::class, 'request_id', 'request_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'request_id', 'request_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'request_id', 'request_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'request_id', 'request_id');
    }
}