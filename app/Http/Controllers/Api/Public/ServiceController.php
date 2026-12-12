<?php

namespace App\Http\Controllers\Api\Public;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Classes\LFM;
use App\Models\Service\Service;
use App\Models\Service\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ServiceController extends Controller
{
    /**
     * لیست خدمات منتشرشده با صفحه‌بندی، جستجو و فیلتر دسته
     * GET /api/public/services?category=slug&search=...&length=12&page=1
     */
    public function index(Request $request)
    {
        $length = min(max((int)$request->input('length', 12), 1), 50);

        $query = $this->publishedQuery()->with('category:id,title,slug');

        if ($request->filled('category'))
        {
            $slug = trim((string)$request->input('category'));

            $query->whereHas('category', fn($q) => $q->where('slug', $slug));
        }

        if ($request->filled('search'))
        {
            $search = trim((string)$request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        $services = $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($length);

        $services->getCollection()->transform(fn(Service $s) => $this->formatService($s));

        return ApiResponse::success($services);
    }

    /**
     * جزئیات یک خدمت با نامک، به‌همراه خدمات مرتبط هم‌دسته
     * GET /api/public/services/{slug}
     */
    public function show(string $slug)
    {
        $service = $this->publishedQuery()
            ->with('category:id,title,slug')
            ->where('slug', $slug)
            ->first();

        if (!$service)
        {
            return ApiResponse::error('خدمت موردنظر پیدا نشد.', null, 404);
        }

        $related = $this->publishedQuery()
            ->with('category:id,title,slug')
            ->where('service_category_id', $service->service_category_id)
            ->where('id', '!=', $service->id)
            ->orderBy('sort_order')
            ->limit(4)
            ->get()
            ->map(fn(Service $s) => $this->formatService($s))
            ->values();

        return ApiResponse::success([
            'service' => $this->formatService($service, true),
            'related' => $related,
        ]);
    }

    /**
     * خدمات پرتقاضا برای صفحه اصلی
     * GET /api/public/services/featured
     */
    public function featured()
    {
        $services = $this->publishedQuery()
            ->with('category:id,title,slug')
            ->where('is_in_demand', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(6)
            ->get()
            ->map(fn(Service $s) => $this->formatService($s))
            ->values();

        return ApiResponse::success($services);
    }

    /**
     * دسته‌بندی‌های اصلی به‌همراه زیرمجموعه و تعداد خدمات منتشرشده
     * GET /api/public/services/categories
     */

    public function categories()
    {
        $categories = ServiceCategory::query()
            ->where('show_on_homepage', true)
            ->with([
                'children' => fn($q) => $q
                    ->orderBy('sort_order')
                    ->orderBy('title')
            ])
            ->withCount([
                'services as published_services_count' =>
                    fn($q) => $this->applyPublished($q)
            ])
            ->orderBy('homepage_sort_order')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->map(function (ServiceCategory $c) {
                return [
                    'id'                => $c->id,
                    'parent_id'         => $c->parent_id,
                    'title'             => $c->title,
                    'slug'              => $c->slug,
                    'description'       => $c->description,
                    'short_description' => $c->short_description,
                    'image_url'         => $this->categoryImageUrl($c),

                    'published_services_count' => $c->published_services_count,

                    'show_on_homepage'      => (bool)$c->show_on_homepage,
                    'homepage_display_type' => $c->homepage_display_type,
                    'homepage_display_size' => $c->homepage_display_size,
                    'homepage_sort_order'   => $c->homepage_sort_order,
                    'request_type'          => $c->request_type,

                    'children' => $c->children->map(fn($child) => [
                        'id'                => $child->id,
                        'title'             => $child->title,
                        'slug'              => $child->slug,
                        'image_url'         => $child->image_url,
                        'short_description' => $child->short_description,
                    ])->values(),
                ];
            })
            ->values();

        return ApiResponse::success($categories);
    }
//    public function categories()
//    {
//        // تنظیمات دستی نمایش دسته‌بندی‌ها در صفحه اصلی
//        $homepageSettings = [
//            // تأسیسات مشهد
//            1 => [
//                'show_on_homepage' => true,
//                'homepage_display_type' => 'card',
//                'homepage_display_size' => 'large',
//                'homepage_sort_order' => 1,
//            ],
//
//            // تأسیسات آب ساختمان
//            2 => [
//                'show_on_homepage' => false,
//                'homepage_display_type' => 'card',
//                'homepage_display_size' => 'medium',
//                'homepage_sort_order' => 2,
//            ],
//
//            // تأسیسات کشاورزی و گلخانه
//            3 => [
//                'show_on_homepage' => true,
//                'homepage_display_type' => 'card',
//                'homepage_display_size' => 'small',
//                'homepage_sort_order' => 3,
//            ],
//
//            // پیمانکاری و معماری
//            4 => [
//                'show_on_homepage' => true,
//                'homepage_display_type' => 'card',
//                'homepage_display_size' => 'medium',
//                'homepage_sort_order' => 4,
//            ],
//
//            // اتفاقات آب؛ دیگر کادر مستقل ندارد
//            5 => [
//                'show_on_homepage' => false,
//                'homepage_display_type' => 'card',
//                'homepage_display_size' => 'medium',
//                'homepage_sort_order' => 5,
//            ],
//
//            // تشخیص ترکیدگی و نم‌زدگی
//            6 => [
//                'show_on_homepage' => true,
//                'homepage_display_type' => 'service_form',
//                'homepage_display_size' => 'large',
//                'homepage_sort_order' => 2,
//                'request_type' => 'leakage_detection',
//            ],
//        ];
//
//        $categories = ServiceCategory::query()
//            ->whereIn('id', [1, 3, 4, 6])
//            ->with([
//                'children' => fn($q) => $q
//                    ->orderBy('sort_order')
//                    ->orderBy('title')
//            ])
//            ->withCount([
//                'services as published_services_count' =>
//                    fn($q) => $this->applyPublished($q)
//            ])
//            ->orderBy('sort_order')
//            ->orderBy('title')
//            ->get()
//            ->map(function (ServiceCategory $c) use ($homepageSettings) {
//
//                $settings = $homepageSettings[ $c->id ] ?? [
//                        'show_on_homepage'      => false,
//                        'homepage_display_type' => 'card',
//                        'homepage_display_size' => 'medium',
//                        'homepage_sort_order'   => 999,
//                    ];
//
//                return [
//                    'id'                => $c->id,
//                    'parent_id'         => $c->parent_id,
//                    'title'             => $c->title,
//                    'slug'              => $c->slug,
//                    'description'       => $c->description,
//                    'short_description' => $c->short_description,
//                    'image_url'         => $this->categoryImageUrl($c),
//
//                    'published_services_count' => $c->published_services_count,
//
//                    'show_on_homepage'      => $settings['show_on_homepage'],
//                    'homepage_display_type' => $settings['homepage_display_type'],
//                    'homepage_display_size' => $settings['homepage_display_size'],
//                    'homepage_sort_order'   => $settings['homepage_sort_order'],
//
//                    'request_type' => $settings['request_type'] ?? null,
//
//                    'children' => $c->children->map(fn($child) => [
//                        'id'    => $child->id,
//                        'title' => $child->title,
//                        'slug'  => $child->slug,
//                    ])->values(),
//                ];
//            })
//            ->values();
//
//        return ApiResponse::success($categories);
//    }


    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function publishedQuery()
    {
        return $this->applyPublished(Service::query());
    }

    private function applyPublished($query)
    {
        return $query
            ->where('is_active', true)
            ->whereNotNull('slug')
            ->where('slug', '!=', '');
    }

    private function formatService(Service $service, bool $withDetail = false): array
    {
        $data = [
            'id'                => $service->id,
            'title'             => $service->title,
            'slug'              => $service->slug,
            'tag'               => $service->tag,
            'icon'              => $service->icon,
            'cover_image'       => $service->cover_image,
            'short_description' => $service->short_description,
            'is_in_demand'      => (bool)$service->is_in_demand,
            'phone'             => $service->phone,
            'category'          => $service->category ? [
                'id'    => $service->category->id,
                'title' => $service->category->title,
                'slug'  => $service->category->slug,
            ] : null,
        ];

        if ($withDetail)
        {
            $data['description'] = $service->description;
        }

        return $data;
    }

    private function categoryImageUrl(ServiceCategory $category): ?string
    {
        if ($category->file_id)
        {
            return LFM::downloadLink($category->file_id);
        }

        if (!$category->image)
        {
            return null;
        }

        if (preg_match('#^https?://#', $category->image))
        {
            return $category->image;
        }

        return Storage::disk('public')->url($category->image);
    }
}