<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search'          => ['nullable', 'string', 'max:100'],
            'category'        => ['nullable', 'string', 'max:150', 'exists:product_categories,slug'],
            'brand'           => ['nullable', 'string', 'max:500'], // "slug1,slug2"
            'min_price'       => ['nullable', 'integer', 'min:0'],
            'max_price'       => ['nullable', 'integer', 'min:0', 'gte:min_price'],
            'only_discounted' => ['nullable', 'boolean'],
            'in_stock'        => ['nullable', 'boolean'],
            'sort'            => ['nullable', 'in:default,newest,price-asc,price-desc,discount'],
            'page'            => ['nullable', 'integer', 'min:1'],
            'per_page'        => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}