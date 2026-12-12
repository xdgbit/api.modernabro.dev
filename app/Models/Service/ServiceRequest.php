<?php

namespace App\Models\Service;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceRequest extends Model
{
    use SoftDeletes;

    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_DONE = 'done';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_NEW,
        self::STATUS_CONTACTED,
        self::STATUS_DONE,
        self::STATUS_CANCELLED,
    ];

    public const TYPE_GENERAL = 'general';
    public const TYPE_EMERGENCY = 'emergency';
    public const TYPE_FREE_SERVICE = 'free_service';
    public const TYPE_LEAKAGE_DETECTION = 'leakage_detection';

    public const TYPES = [
        self::TYPE_GENERAL,
        self::TYPE_LEAKAGE_DETECTION,
        self::TYPE_EMERGENCY,
        self::TYPE_FREE_SERVICE,
    ];

    protected $fillable = [
        'service_id',
        'service_slug',
        'request_type',
        'name',
        'phone',
        'address',
        'message',
        'scheduled_at',
        'status',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_NEW);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('request_type', $type);
    }
}
