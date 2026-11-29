<?php

namespace App\Repositories\Product;

use App\Models\Product\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProductRepository implements ProductRepositoryInterface
{
    private const SORTABLE = ['id', 'name', 'price', 'stock', 'created_at'];

    // مقادیر sort که از فرانت می‌آیند
    private const SORT_MAP = [
        'newest'     => ['created_at', 'desc'],
        'price-asc'  => ['final_price', 'asc'],
        'price-desc' => ['final_price', 'desc'],
        'discount'   => ['discount_percent', 'desc'],
    ];

    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['brand:id,title,slug', 'category:id,title,slug']);

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters);

        return $query->paginate($perPage);
    }

    private function applyFilters(Builder $query, array $f): void
    {
        // API عمومی: is_active = true ؛ ادمین می‌تواند این کلید را نفرستد
        if (array_key_exists('is_active', $f)) {
            $query->where('is_active', (bool) $f['is_active']);
        }

        if ($this->filled($f['status'] ?? null)) {
            $query->where('status', $f['status']);
        }

        // فیلترهای id (ادمین)
        if ($this->filled($f['brand_id'] ?? null)) {
            $query->where('brand_id', $f['brand_id']);
        }

        if ($this->filled($f['category_id'] ?? null)) {
            $query->where('category_id', $f['category_id']);
        }

        // فیلترهای slug (فرانت عمومی)
        if ($this->filled($f['category'] ?? null)) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $f['category']));
        }

        $brandSlugs = $this->toList($f['brand'] ?? null);
        if ($brandSlugs) {
            $query->whereHas('brand', fn ($b) => $b->whereIn('slug', $brandSlugs));
        }

        // بازه قیمت روی قیمت نهایی
        if ($this->filled($f['min_price'] ?? null)) {
            $query->where('final_price', '>=', (int) $f['min_price']);
        }

        if ($this->filled($f['max_price'] ?? null)) {
            $query->where('final_price', '<=', (int) $f['max_price']);
        }

        if (!empty($f['only_discounted'])) {
            $query->where('discount_percent', '>', 0);
        }

        if (!empty($f['in_stock'])) {
            $query->where('stock', '>', 0);
        }

        if ($this->filled($f['search'] ?? null)) {
            $term = '%' . $this->escapeLike($f['search']) . '%';

            $query->where(fn ($q) => $q
                ->where('name', 'like', $term)
                ->orWhere('sku', 'like', $term)
                ->orWhereHas('brand', fn ($b) => $b->where('title', 'like', $term)));
        }
    }

    private function applySort(Builder $query, array $f): void
    {
        $sort = $f['sort'] ?? null;

        if (isset(self::SORT_MAP[$sort])) {
            [$column, $direction] = self::SORT_MAP[$sort];
        } else {
            // مسیر قدیمی ادمین: sort=name&direction=asc
            $column = in_array($sort, self::SORTABLE, true) ? $sort : 'created_at';
            $direction = ($f['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        }

        // ترتیب ثانویه با id تا صفحه‌بندی بین صفحات تکراری نشود
        $query->orderBy($column, $direction)->orderByDesc('id');
    }

    private function filled(mixed $value): bool
    {
        return $value !== null && $value !== '';
    }

    private function toList(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter($value));
        }

        return array_values(array_filter(explode(',', (string) $value)));
    }

    // جلوگیری از اثر کاراکترهای % و _ در جستجو
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}