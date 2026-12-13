<?php

namespace App\Models\Service;

use App\Http\Helpers\Classes\LFM;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'services';

    protected $fillable = [
        'title',
        'slug',
        'service_category_id',
        'tag',
        'icon',
        'status',
        'is_in_demand',
        'sort_order',
        'description',
        'short_description',
        'meta_title',
        'meta_description',
        'phone',
        'sms_phone_type',
        'sms_notify_enabled',
        'sms_notification_phone',
    ];
    protected $appends = ['cover_image'];

    protected $casts = [
        'is_active'          => 'boolean',
        'is_in_demand'       => 'boolean',
        'sort_order'         => 'integer',
        'sms_notify_enabled' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ServiceImage::class, 'service_id')->orderBy('sort_order');
    }

    public function getCoverImageAttribute()
    {
        $file = $this->images()
            ->where('is_cover', true)
            ->first();

        return $file ? LFM::downloadLink($file->file_id, '404.jpg') : null;
    }
}