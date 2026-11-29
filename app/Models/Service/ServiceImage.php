<?php

namespace App\Models\Service;

use App\Http\Helpers\Classes\LFM;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceImage extends Model
{
    protected $table = 'service_images';
    protected $guarded = [];
    protected $appends = ['image_src'];
    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function getImageSrcAttribute()
    {
        $file_id = $this->file_id ? $this->file_id : 0;

        return LFM::downloadLink($file_id, '404.jpg');
    }
}