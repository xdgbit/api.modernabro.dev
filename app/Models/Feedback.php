<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Feedback extends Model
{
    use SoftDeletes;

    protected $table = 'feedbacks';

    public const TYPES = ['critique', 'suggestion', 'report'];

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'type',
        'name',
        'mobile',
        'anonymous',
        'message',
        'status',
        'ip_address',
        'approved_at',
    ];

    protected $casts = [
        'anonymous'   => 'boolean',
        'approved_at' => 'datetime',
    ];

    // در هیچ خروجی عمومی، شماره و IP نباید دیده شوند
    protected $hidden = ['mobile', 'ip_address'];

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    // نام نمایشی: اگر ناشناس باشد null برمی‌گردد
    public function publicName(): ?string
    {
        return $this->anonymous ? null : $this->name;
    }
}