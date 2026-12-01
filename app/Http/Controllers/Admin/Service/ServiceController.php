<?php

namespace App\Http\Controllers\Admin\Service;

use App\Helpers\ApiResponse;
use Illuminate\Http\Request;
use App\Models\Service\Service;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use App\Models\Service\ServiceCategory;

class ServiceController extends Controller
{
    public function stats()
    {
        $total = Service::count();
        $active = Service::where('is_active', true)->count();
        $inactive = Service::where('is_active', false)->count();
        $featured = Service::where('is_in_demand', true)->count();
        $categoriesCount = ServiceCategory::count();

        // خدمات نیازمند بازبینی: غیرفعال، یا بدون صفحه جزئیات (slug خالی)
        $attentionQuery = Service::query()
            ->where(function ($query) {
                $query->where('is_active', false)
                    ->orWhereNull('slug')
                    ->orWhere('slug', '');
            });

        $attentionCount = (clone $attentionQuery)->count();

        $attentionServices = (clone $attentionQuery)
            ->with('category:id,title')
            ->orderBy('sort_order')
            ->limit(50)
            ->get()
            ->map(fn(Service $service) => [
                'id'              => $service->id,
                'title'           => $service->title,
                'slug'            => $service->slug,
                'category'        => $service->category?->title,
                'is_active'       => $service->is_active,
                'has_detail_page' => !empty($service->slug),
                'sort_order'      => $service->sort_order,
            ])
            ->values();

        return ApiResponse::success([
            'total'              => $total,
            'active'             => $active,
            'inactive'           => $inactive,
            'featured'           => $featured,
            'in_demand'          => $featured,
            'categories_count'   => $categoriesCount,
            'attention_count'    => $attentionCount,
            'fa_attention_count' => ConvertNumbersEntoFa($attentionCount),
            'attention_services' => $attentionServices,
        ]);
    }

    public function datatable(Request $request)
    {
        $search = trim((string)$request->input('search', ''));
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $length = max(1, (int)$request->input('length', 10));
        $columnName = $request->input('column_name', 'id');

        $allowedColumns = ['id', 'title', 'slug', 'sort_order', 'is_active', 'is_in_demand'];
        $columnName = in_array($columnName, $allowedColumns, true) ? $columnName : 'id';

        $query = Service::query()->with('category:id,title');

        if ($search !== '')
        {
            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('tag', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($query) use ($search) {
                        $query->where('title', 'like', "%{$search}%");
                    });
            });
        }

        $this->applyFilters($query, $request);

        $services = $query
            ->orderBy($columnName, $dir)
            ->paginate($length);

        $services->getCollection()->transform(
            fn(Service $service) => $this->transformRow($service)
        );

        return ApiResponse::success($services);
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('title'))
        {
            $query->where('title', 'like', '%' . trim($request->title) . '%');
        }

        if ($request->filled('slug'))
        {
            $query->where('slug', 'like', '%' . trim($request->slug) . '%');
        }

        if ($request->filled('category'))
        {
            $category = trim($request->category);

            $query->whereHas('category', function ($query) use ($category) {
                $query->where('title', 'like', "%{$category}%");
            });
        }

        if ($request->filled('is_active'))
        {
            $status = filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if (!is_null($status))
            {
                $query->where('is_active', $status);
            }
        }

        if ($request->filled('in_demand'))
        {
            $query->where('is_in_demand', filter_var($request->in_demand, FILTER_VALIDATE_BOOLEAN));
        }
    }

    public function jspanel(Request $request)
    {
        $serviceId = $request->input('service_id');

        $categories = ServiceCategory::query()
            ->select(['id', 'title'])
            ->orderBy('title')
            ->get();

        $service = null;

        if ($serviceId)
        {
            $service = Service::query()->find($serviceId);

            if (!$service)
            {
                return ApiResponse::error(
                    'خدمت موردنظر پیدا نشد.',
                    null,
                    404
                );
            }
        }

        return ApiResponse::success([
            'categories'   => $categories,
            'service'      => $service,
            'sms_template' => [
                'preview'   => config('sms_panels.sms_ir.templates.service_request_notify.preview'),
                'variables' => ['{service}', '{name}', '{phone}'],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateService($request);

        $service = Service::create($validated);
        if ($service->sms_notify_enabled && $service->phone)
        {
            //todo
//         SmsService::sendPatternTemplate(
//                mobile: $service->phone,
//                patternId: config('sms.templates.service_request_notify.pattern_id'),
//                values: [
//                    'service' => $service->title,
//                    'name'    => $data['name'],
//                    'phone'   => $data['phone'],
//                ],
//            );
        }

        return ApiResponse::success($service->fresh(['category']));
    }

    public function update(Request $request, Service $service)
    {
        $validated = $this->validateService($request, $service);

        $service->update($validated);

        return ApiResponse::success($service->fresh(['category']));
    }

    public function destroy(Service $service)
    {
        $service->delete();

        return ApiResponse::success(null, 'خدمت با موفقیت حذف شد.');
    }

    private function validateService(Request $request, ?Service $service = null): array
    {
        return $request->validate([
            'title'               => ['required', 'string', 'max:255'],
            'slug'                => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('services', 'slug')->ignore($service?->id),
            ],
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'tag'                 => ['nullable', 'string', 'max:100'],
            'is_active'           => ['required', 'boolean'],
            'phone'               => ['required', 'string'],
            'is_in_demand'        => ['boolean'],
            'sort_order'          => ['required', 'integer', 'min:0'],
            'short_description'   => ['nullable', 'string', 'max:500'],
            'description'         => ['nullable', 'string'],
            'sms_notify_enabled'  => ['boolean'],
        ]);
    }

    private function transformRow(Service $service): array
    {
        [$statusLabel, $statusClass] = $service->is_active
            ? ['منتشر شده', 'bg-emerald-100 text-emerald-700']
            : ['پیش‌نویس', 'bg-slate-100 text-slate-600'];

        return [
            'id'           => $service->id,
            'title'        => $service->title,
            'slug'         => $service->slug,
            'tag'          => $service->tag,
            'icon'         => $service->icon,
            'cover_image'  => $service->cover_image,
            'sort_order'   => $service->sort_order,
            'is_in_demand' => (bool)$service->is_in_demand,
            'category'     => [
                'id'    => $service->category?->id,
                'title' => $service->category?->title,
            ],
            'is_active'    => $service->is_active,
            'status_label' => $statusLabel,
            'status_class' => $statusClass,
        ];
    }
}