<?php

namespace App\Http\Resources\Product;

use App\Http\Helpers\Classes\LFM;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'slug'                => $this->slug,
            'name'                => $this->name,
            'sku'                 => $this->sku,
            'cover_image'         => $this->cover_image,
            'images'              => $this->whenLoaded('files', fn () =>
            $this->files
                ->sortBy(fn ($f) => $f->is_cover ? 0 : 1)
                ->map(fn ($f) => LFM::downloadLink($f->file_id, '404.jpg'))
                ->values()
            ),
            'description'         => $this->description,
            'display_rating'      => $this->display_rating,

            // Pricing
            'price'               => $this->price,
            'final_price'         => $this->final_price,
            'discount_percent'    => $this->discount_percent,

            // Inventory
            'stock'               => $this->stock,
            'low_stock_threshold' => $this->low_stock_threshold,
            'stock_status'        => $this->stockStatus(),

            // Status
            'is_active'           => $this->status === 'active',
// داخل toArray
            'short_description'   => $this->description,
            'long_description'    => $this->description,

            // SEO
            'meta_title'       => $this->meta_title,
            'meta_description' => $this->meta_description,

            'attributes'     => $this->whenLoaded('attributes', fn() => $this->attributes->map(fn($a) => [
                'title' => $a->title,
                'value' => $a->value,
            ])->values()
            ),

            // Relations (کلید)
            'brand_id'       => $this->brand_id,
            'brand_slug'     => $this->whenLoaded('brand', fn() => $this->brand?->slug),
            'brand_title'    => $this->whenLoaded('brand', fn() => $this->brand?->title),
            'category_id'    => $this->category_id,
            'category_slug'  => $this->whenLoaded('category', fn() => $this->category?->slug),
            'category_title' => $this->whenLoaded('category', fn() => $this->category?->title),
        ];
    }

    private function stockStatus(): string
    {
        if ($this->stock <= 0)
        {
            return 'out_of_stock';
        }

        if ($this->stock <= $this->low_stock_threshold)
        {
            return 'low_stock';
        }

        return 'in_stock';
    }
}