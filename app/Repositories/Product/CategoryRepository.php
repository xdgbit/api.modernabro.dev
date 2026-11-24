<?php

namespace App\Repositories\Product;

use App\Models\Product\ProductCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CategoryRepository implements CategoryRepositoryInterface
{
    private const SORTABLE = ['id', 'title', 'created_at'];

    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = ProductCategory::query();

        if (!empty($filters['search']))
        {
            $query->where('title', 'like', '%' . $filters['search'] . '%');
        }

        $sort = in_array($filters['sort'] ?? null, self::SORTABLE, true)
            ? $filters['sort']
            : 'title';

        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sort, $direction)->paginate($perPage);
    }
}