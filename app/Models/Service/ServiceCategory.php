<?php

namespace App\Models\Service;

use App\Http\Helpers\Classes\LFM;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceCategory extends Model
{
    use HasFactory;

    protected $table = 'service_categories';
    protected $appends = ['image_url'];

    protected $fillable = [
        'title',
        'slug',
        'short_description',
        'description',
        'image',
        'icon',
        'file_id',
        'sort_order',
        'is_active',
        'meta_title',
        'meta_description',
        'show_on_homepage',
        'homepage_display_type',
        'homepage_display_size',
        'homepage_sort_order',
        'request_type',
        'phone',
        'sms_phone_type',
        'sms_notify_enabled',
        'sms_notification_phone',
    ];

    protected function casts(): array
    {
        return [
            'show_on_homepage'    => 'boolean',
            'homepage_sort_order' => 'integer',
            'sort_order'          => 'integer',
        ];
    }

    protected $casts = [
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
    ];

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'service_category_id')
            ->orderBy('sort_order');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function getImageUrlAttribute(): ?string
    {
        if ($this->file_id)
        {
            return LFM::downloadLink($this->file_id);
        }

        if (!$this->image)
        {
            return null;
        }

        if (preg_match('#^https?://#', $this->image) || str_starts_with($this->image, '/storage/'))
        {
            return $this->image;
        }

        return \Storage::disk('public')->url($this->image);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}