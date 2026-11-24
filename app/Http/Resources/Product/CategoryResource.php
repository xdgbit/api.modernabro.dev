<?php

namespace App\Http\Resources\Product;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'parent_id'   => $this->parent_id,
            'title'       => $this->title,
            'slug'        => $this->slug,
            'description' => $this->description,
            'sort_order'  => $this->sort_order,
            'image_url'   => $this->image_url,
            'created_at'  => $this->created_at?->toISOString(),
        ];
    }
}