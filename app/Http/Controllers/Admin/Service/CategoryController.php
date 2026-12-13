<?php

namespace App\Http\Controllers\Admin\Service;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Classes\LFM;
use App\Models\Service\ServiceCategory;
use App\Models\SiteSetting;
use App\Models\SmsTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    private const ALLOWED_SORT_COLUMNS = [
        'id',
        'title',
        'slug',
        'sort_order',
        'children_count',
        'services_count',
    ];

    private const LFM_FOLDER = 'service_category_img';
    private const LFM_OWNER = 'user_expert';

    private const LEGACY_IMAGE_DISK = 'public';
    private const LEGACY_IMAGE_DIR = 'service_categories';

    private const DISPLAY_TYPES = [
        'card',
        'banner',
        'featured',
        'service_form',
    ];

    private const DISPLAY_SIZES = [
        'small',
        'medium',
        'large',
    ];

    /*
    |--------------------------------------------------------------------------
    | Statistics
    |--------------------------------------------------------------------------
    */

    public function stats()
    {
        $total = ServiceCategory::count();

        $rootCount = ServiceCategory::whereNull('parent_id')->count();

        $childCount = ServiceCategory::whereNotNull('parent_id')->count();

        $emptyQuery = ServiceCategory::query()
            ->whereDoesntHave('services');

        $emptyCount = (clone $emptyQuery)->count();

        $emptyCategories = (clone $emptyQuery)
            ->with('parent:id,title')
            ->orderBy('title')
            ->limit(50)
            ->get()
            ->map(fn(ServiceCategory $category) => [
                'id'     => $category->id,
                'title'  => $category->title,
                'parent' => $category->parent
                    ? [
                        'id'    => $category->parent->id,
                        'title' => $category->parent->title,
                    ]
                    : null,
            ])
            ->values();

        return ApiResponse::success([
            'total'            => $total,
            'root_count'       => $rootCount,
            'child_count'      => $childCount,
            'empty_count'      => $emptyCount,
            'fa_empty_count'   => ConvertNumbersEntoFa($emptyCount),
            'empty_categories' => $emptyCategories,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Datatable
    |--------------------------------------------------------------------------
    */

    public function datatable(Request $request)
    {
        $search = trim((string)$request->input('search', ''));

        $dir = $request->input('dir') === 'asc'
            ? 'asc'
            : 'desc';

        $length = min(
            max((int)$request->input('length', 10), 1),
            100
        );

        $columnName = $request->input('column_name');

        $columnName = in_array(
            $columnName,
            self::ALLOWED_SORT_COLUMNS,
            true
        ) ? $columnName : 'id';

        $query = ServiceCategory::query()
            ->with('parent:id,title')
            ->withCount(['children', 'services']);

        if ($search !== '')
        {
            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $this->applyFilters($query, $request);

        $categories = $query
            ->orderBy($columnName, $dir)
            ->paginate($length);

        $categories->getCollection()->transform(
            fn(ServiceCategory $category) => $this->transformRow($category)
        );

        return ApiResponse::success($categories);
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('title'))
        {
            $query->where(
                'title',
                'like',
                '%' . trim($request->title) . '%'
            );
        }

        if ($request->filled('slug'))
        {
            $query->where(
                'slug',
                'like',
                '%' . trim($request->slug) . '%'
            );
        }

        if ($request->filled('type'))
        {
            match ($request->input('type'))
            {
                'root' => $query->whereNull('parent_id'),
                'child' => $query->whereNotNull('parent_id'),
                default => null,
            };
        }

        if ($request->filled('parent_id'))
        {
            $query->where('parent_id', (int)$request->parent_id);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | JS Panel Data
    |--------------------------------------------------------------------------
    */

    public function jspanel(Request $request)
    {
        $categoryId = $request->input('category_id');

        // فقط دسته‌های اصلی به عنوان والد انتخاب می‌شوند.
        $parents = ServiceCategory::query()
            ->whereNull('parent_id')
            ->select(['id', 'title'])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $category = null;

        if ($categoryId)
        {
            $category = ServiceCategory::query()
                ->find($categoryId);

            if (!$category)
            {
                return ApiResponse::error(
                    'دسته‌بندی خدمات موردنظر پیدا نشد.',
                    null,
                    404
                );
            }

            $this->withImageUrl($category);
        }
        $SiteSetting = SiteSetting::query()->firstOrFail();
        $contact_phone = $SiteSetting->contact_phone;
        $smsTemplate = SmsTemplate::query()
            ->where('name', 'request_confirmation_to_admin')
            ->first();

        return ApiResponse::success([
            'parents'       => $parents,
            'category'      => $category,
            'support_phone' => $contact_phone,
            'sms_template'  => $smsTemplate->body,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Store
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $this->validateCategory($request);

        $parentError = $this->validateParent(
            $validated['parent_id'] ?? null
        );

        if ($parentError)
        {
            return $parentError;
        }

        if ($request->hasFile('image'))
        {
            $validated['file_id'] = $this->uploadToLfm(
                $request->file('image')
            );
        }

        $category = ServiceCategory::create($validated);

        return ApiResponse::success(
            $category->fresh('parent'),
            'دسته‌بندی خدمات با موفقیت ایجاد شد.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update
    |--------------------------------------------------------------------------
    */

    public function update(
        Request         $request,
        ServiceCategory $serviceCategory
    )
    {
        $validated = $this->validateCategory(
            $request,
            $serviceCategory
        );

        $newParentId = $validated['parent_id'] ?? null;

        $parentChanged = (int)($newParentId ?? 0)
            !== (int)($serviceCategory->parent_id ?? 0);

        if ($newParentId)
        {
            $parentError = $this->validateParent(
                $newParentId,
                $serviceCategory
            );

            if ($parentError)
            {
                return $parentError;
            }
        }

        // اگر دسته زیرمجموعه دارد، فقط در صورت تغییر والد محدود می‌شود.
        if (
            $parentChanged &&
            $serviceCategory->children()->exists()
        )
        {
            return ApiResponse::error(
                'این دسته زیرمجموعه دارد و نمی‌تواند زیر دسته دیگری قرار گیرد.',
                null,
                422
            );
        }

        $oldFileId = $serviceCategory->file_id;
        $oldLegacyImage = $serviceCategory->image;

        if ($request->hasFile('image'))
        {
            $validated['file_id'] = $this->uploadToLfm(
                $request->file('image')
            );

            $validated['image'] = null;
        }
        elseif ($request->boolean('remove_image'))
        {
            $validated['file_id'] = null;
            $validated['image'] = null;
        }

        DB::transaction(function () use (
            $serviceCategory,
            $validated
        ) {
            $serviceCategory->update($validated);
        });

        if (
            array_key_exists('image', $validated) &&
            $oldLegacyImage
        )
        {
            $this->deleteLegacyImage($oldLegacyImage);
        }

        if (
            array_key_exists('file_id', $validated) &&
            $oldFileId &&
            $oldFileId !== $validated['file_id']
        )
        {
            $this->deleteLfmFile($oldFileId);
        }

        return ApiResponse::success(
            $serviceCategory->fresh('parent'),
            'دسته‌بندی خدمات با موفقیت ویرایش شد.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Parent Validation
    |--------------------------------------------------------------------------
    */

    private function validateParent(
        ?int             $parentId,
        ?ServiceCategory $category = null
    )
    {
        if (!$parentId)
        {
            return null;
        }

        $parent = ServiceCategory::find($parentId);

        if (!$parent)
        {
            return ApiResponse::error(
                'دسته والد پیدا نشد.',
                null,
                422
            );
        }

        if ($category && $parent->id === $category->id)
        {
            return ApiResponse::error(
                'یک دسته نمی‌تواند والد خودش باشد.',
                null,
                422
            );
        }

        if ($parent->parent_id !== null)
        {
            return ApiResponse::error(
                'فقط دسته‌های اصلی می‌توانند به عنوان والد انتخاب شوند.',
                null,
                422
            );
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Delete
    |--------------------------------------------------------------------------
    */

    public function destroy(ServiceCategory $serviceCategory)
    {
        if ($serviceCategory->services()->exists())
        {
            return ApiResponse::error(
                'این دسته‌بندی خدمات، خدمت دارد و قابل حذف نیست.',
                null,
                422
            );
        }

        if ($serviceCategory->children()->exists())
        {
            return ApiResponse::error(
                'این دسته‌بندی خدمات زیرمجموعه دارد و قابل حذف نیست.',
                null,
                422
            );
        }

        $oldFileId = $serviceCategory->file_id;
        $oldLegacyImage = $serviceCategory->image;

        $serviceCategory->delete();

        if ($oldFileId)
        {
            $this->deleteLfmFile($oldFileId);
        }

        if ($oldLegacyImage)
        {
            $this->deleteLegacyImage($oldLegacyImage);
        }

        return ApiResponse::success(
            null,
            'دسته‌بندی خدمات با موفقیت حذف شد.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    private function validateCategory(
        Request          $request,
        ?ServiceCategory $category = null
    ): array
    {
        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                'exists:service_categories,id',
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('service_categories', 'slug')
                    ->ignore($category?->id),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

            'remove_image' => [
                'nullable',
                'boolean',
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'show_on_homepage' => [
                'required',
                'boolean',
            ],

            'homepage_display_type' => [
                'required',
                Rule::in(self::DISPLAY_TYPES),
            ],

            'homepage_display_size' => [
                'required',
                Rule::in(self::DISPLAY_SIZES),
            ],

            'homepage_sort_order' => [
                'required',
                'integer',
                'min:0',
            ],

            'request_type'       => [
                'nullable',
                'string',
                'max:100',
            ],

            // SMS settings
            'sms_notify_enabled' => [
                'required',
                'boolean',
            ],

            'sms_phone_type' => [
                'required_if:sms_notify_enabled,1',
                'nullable',
                Rule::in(['support', 'custom']),
            ],

            'sms_notification_phone' => [
                'nullable',
                'required_if:sms_phone_type,custom',
                'string',
                'regex:/^09[0-9]{9}$/',
            ],
        ]);

        unset(
            $validated['image'],
            $validated['remove_image']
        );

        $validated['slug'] = !empty($validated['slug'])
            ? $validated['slug']
            : $this->makeUniqueSlug(
                $validated['title'],
                $category?->id
            );

        $validated['sort_order'] =
            $validated['sort_order']
            ?? ($category?->sort_order ?? 0);

        $validated['show_on_homepage'] =
            (bool)$validated['show_on_homepage'];

        $validated['homepage_sort_order'] =
            (int)$validated['homepage_sort_order'];

        // SMS settings
        $validated['sms_notify_enabled'] =
            (bool)$validated['sms_notify_enabled'];

        $validated['sms_phone_type'] =
            $validated['sms_phone_type'] ?? 'support';

        // شماره اختصاصی فقط در حالت custom معتبر است.
        if ($validated['sms_phone_type'] !== 'custom')
        {
            $validated['sms_notification_phone'] = null;
        }
        else
        {
            $validated['sms_notification_phone'] = $validated['sms_notification_phone'] ?? null;
        }

        // نوع درخواست فقط برای فرم ثبت درخواست نگهداری می‌شود.
        if ($validated['homepage_display_type'] !== 'service_form')
        {
            $validated['request_type'] = null;
        }

        return $validated;
    }


    /*
    |--------------------------------------------------------------------------
    | Image Upload
    |--------------------------------------------------------------------------
    */

    private function uploadToLfm($image): int
    {
        $file = LFM::fileUpload(
            $image,
            self::LFM_FOLDER,
            self::LFM_OWNER
        );

        return $file->id;
    }

    private function deleteLfmFile(int $fileId): void
    {
        // در صورت وجود متد حذف در کلاس LFM، این قسمت را تکمیل کنید.
    }

    private function deleteLegacyImage(?string $path): void
    {
        if (!$path || preg_match('#^https?://#', $path))
        {
            return;
        }

        $relative = ltrim(
            preg_replace('#^/?storage/#', '', $path),
            '/'
        );

        if (!str_starts_with(
            $relative,
            self::LEGACY_IMAGE_DIR . '/'
        ))
        {
            return;
        }

        Storage::disk(self::LEGACY_IMAGE_DISK)
            ->delete($relative);
    }

    private function resolveImageUrl(
        ServiceCategory $category
    ): ?string
    {
        if ($category->file_id)
        {
            return LFM::downloadLink($category->file_id);
        }

        return $this->legacyImageUrl($category->image);
    }

    private function legacyImageUrl(?string $path): ?string
    {
        if (!$path)
        {
            return null;
        }

        if (
            preg_match('#^https?://#', $path) ||
            str_starts_with($path, '/storage/')
        )
        {
            return $path;
        }

        return Storage::disk(self::LEGACY_IMAGE_DISK)
            ->url($path);
    }

    private function withImageUrl(
        ServiceCategory $category
    ): ServiceCategory
    {
        $category->image_url = $this->resolveImageUrl($category);

        return $category;
    }

    /*
    |--------------------------------------------------------------------------
    | Slug
    |--------------------------------------------------------------------------
    */

    private function makeUniqueSlug(
        string $title,
        ?int   $ignoreId = null
    ): string
    {
        $base = Str::slug($title) ?: 'service-category';

        $slug = $base;
        $i = 2;

        while (
        ServiceCategory::query()
            ->where('slug', $slug)
            ->when(
                $ignoreId,
                fn($q) => $q->where('id', '!=', $ignoreId)
            )
            ->exists()
        )
        {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /*
    |--------------------------------------------------------------------------
    | Datatable Transformer
    |--------------------------------------------------------------------------
    */

    private function transformRow(
        ServiceCategory $category
    ): array
    {
        return [
            'id'    => $category->id,
            'title' => $category->title,
            'slug'  => $category->slug,

            'parent' => $category->parent
                ? [
                    'id'    => $category->parent->id,
                    'title' => $category->parent->title,
                ]
                : null,

            'children_count' => $category->children_count,
            'services_count' => $category->services_count,

            'sort_order' => $category->sort_order,

            'show_on_homepage'      => $category->show_on_homepage,
            'homepage_display_type' => $category->homepage_display_type,
            'homepage_display_size' => $category->homepage_display_size,
            'homepage_sort_order'   => $category->homepage_sort_order,

            'request_type' => $category->request_type,

            'image_url' => $this->resolveImageUrl($category),
        ];
    }
}
