<?php

namespace App\Http\Controllers\Admin\Service;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Classes\LFM;
use App\Models\Service\Service;
use App\Models\Service\ServiceImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ImageController extends Controller
{
    public function list(Service $service)
    {
        return ApiResponse::success($this->rows($service));
    }

    public function upload(Request $request, Service $service)
    {
        $request->validate([
            'images'   => ['required', 'array'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        DB::transaction(function () use ($request, $service) {
            $order = $service->images()->max('sort_order') ?? -1;

            foreach ($request->file('images') as $image) {
                $file = LFM::fileUpload($image, 'service_img', 'user_expert');

                $service->images()->create([
                    'file_id'    => $file->id,
                    'sort_order' => ++$order,
                ]);
            }

            $this->normalize($service);
        });

        return ApiResponse::success($this->rows($service));
    }

    public function cover(Service $service, ServiceImage $serviceImage)
    {
        abort_unless($serviceImage->service_id === $service->id, 404);

        DB::transaction(function () use ($service, $serviceImage) {
            $service->images()->update(['is_cover' => false]);
            $serviceImage->update(['is_cover' => true]);
        });

        return ApiResponse::success($this->rows($service));
    }

    public function order(Request $request, Service $service)
    {
        $validated = $request->validate([
            'images'              => ['required', 'array', 'min:1'],
            'images.*.id'         => ['required', 'integer', 'distinct'],
            'images.*.sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $ids = collect($validated['images'])->pluck('id');

        abort_if(
            $service->images()->count() !== $ids->count()
            || $service->images()->whereIn('id', $ids)->count() !== $ids->count(),
            422,
            'لیست تصاویر با تصاویر این خدمت همخوانی ندارد.'
        );

        DB::transaction(function () use ($service, $validated) {
            foreach ($validated['images'] as $item) {
                $service->images()
                    ->where('id', $item['id'])
                    ->update(['sort_order' => $item['sort_order']]);
            }

            $this->normalize($service);
        });

        return ApiResponse::success($this->rows($service));
    }

    public function delete(Service $service, ServiceImage $serviceImage)
    {
        abort_unless($serviceImage->service_id === $service->id, 404);

        DB::transaction(function () use ($service, $serviceImage) {
            $serviceImage->delete();
            $this->normalize($service);
        });

        return ApiResponse::success(null, 'تصویر با موفقیت حذف شد.');
    }

    /**
     * ترتیب را به صورت 0..n-1 بازنویسی می‌کند و
     * در صورت نبودن تصویر اصلی، اولین تصویر را اصلی می‌کند.
     */
    private function normalize(Service $service): void
    {
        $images = $service->images()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($images as $index => $image) {
            if ((int) $image->sort_order !== $index) {
                $image->update(['sort_order' => $index]);
            }
        }

        if ($images->isNotEmpty() && $images->where('is_cover', true)->isEmpty()) {
            $images->first()->update(['is_cover' => true]);
        }
    }

    private function rows(Service $service): array
    {
        return $service->images()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (ServiceImage $image) => $this->transformRow($image))
            ->values()
            ->all();
    }

    private function transformRow(ServiceImage $image): array
    {
        return [
            'id'         => $image->id,
            'file_id'    => $image->file_id,
            'image_src'  => LFM::downloadLink($image->file_id),
            'sort_order' => (int) $image->sort_order,
            'is_cover' => (bool) $image->is_cover,
        ];
    }
}