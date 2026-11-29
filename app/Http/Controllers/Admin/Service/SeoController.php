<?php

namespace App\Http\Controllers\Admin\Service;

use App\Helpers\ApiResponse;
use Illuminate\Http\Request;
use App\Models\Service\Service;
use App\Http\Controllers\Controller;
use Illuminate\Validation\ValidationException;

class SeoController extends Controller
{
    public function show(Service $service)
    {
        return ApiResponse::success([
            'slug'             => $service->slug,
            'meta_title'       => $service->meta_title,
            'meta_description' => $service->meta_description,
        ]);
    }

    public function update(Request $request, Service $service)
    {
        $validated = $request->validate([
            'slug'             => ['required', 'string', 'max:255'],
            'meta_title'       => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:300'],
        ]);

        $slug = $this->normalizeSlug($validated['slug']);

        if (!$slug)
        {
            throw ValidationException::withMessages([
                'slug' => 'نامک وارد شده معتبر نیست.',
            ]);
        }

        $exists = Service::where('slug', $slug)
            ->where('id', '!=', $service->id)
            ->exists();

        if ($exists)
        {
            throw ValidationException::withMessages([
                'slug' => 'این نامک قبلاً برای خدمت دیگری استفاده شده است.',
            ]);
        }

        $service->slug = $slug;
        $service->meta_title = $validated['meta_title'] ?? null;
        $service->meta_description = $validated['meta_description'] ?? null;

        $service->save();

        return ApiResponse::success(
            [
                'seo' => $service->only([
                    'slug',
                    'meta_title',
                    'meta_description',
                ]),
            ],
            'تنظیمات سئو خدمت با موفقیت ذخیره شد.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Slug
    |--------------------------------------------------------------------------
    | اجازه به حروف فارسی، انگلیسی، عدد و خط تیره
    |--------------------------------------------------------------------------
    */

    private function normalizeSlug(string $value): string
    {
        $value = trim(mb_strtolower($value));

        $value = preg_replace('/[\s_]+/u', '-', $value);
        $value = preg_replace('/[^\p{L}\p{N}\-]+/u', '', $value);
        $value = preg_replace('/-+/', '-', $value);

        return trim($value, '-');
    }
}