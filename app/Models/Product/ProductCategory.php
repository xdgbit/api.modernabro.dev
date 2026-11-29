<?php

namespace App\Models\Product;

use App\Http\Helpers\Classes\LFM;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'product_categories';
    protected $appends = ['image_url'];

    protected $fillable = [
        'parent_id',
        'title',
        'slug',
        'description',
        'image',
        'file_id',
        'sort_order',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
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
}