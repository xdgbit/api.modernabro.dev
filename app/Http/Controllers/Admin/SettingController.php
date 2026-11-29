<?php

namespace App\Http\Controllers\Admin;

use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;

class SettingController extends Controller
{
    /**
     * ذخیره تنظیمات سایت
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            // هویت برند
            'brand_name'          => ['required', 'string', 'max:255'],
            'brand_subtitle'      => ['nullable', 'string', 'max:255'],
            'logo'                => ['nullable', 'image', 'max:2048'],

            // متون عمومی
            'footer_description'  => ['nullable', 'string'],
            'trust_text'          => ['nullable', 'string', 'max:255'],
            'copyright_text'      => ['nullable', 'string', 'max:255'],
            'about_text'          => ['nullable', 'string'],
            'working_hours'       => ['nullable', 'string', 'max:255'],

            // اطلاعات تماس
            'contact_phone'       => ['nullable', 'string', 'max:255'],
            'contact_email'       => ['nullable', 'email', 'max:255'],
            'contact_address'     => ['nullable', 'string', 'max:255'],
            'contact_map_url'     => ['nullable', 'url', 'max:255'],

            // شبکه‌های اجتماعی
            'socials'             => ['nullable', 'array'],
            'socials.*.title'     => ['required_with:socials', 'string', 'max:100'],
            'socials.*.url'       => ['required_with:socials', 'url', 'max:255'],
        ]);

        $setting = DB::transaction(function () use ($request, $validated) {

            $setting = SiteSetting::current();

            // آپلود لوگو
            if ($request->hasFile('logo')) {

                // حذف لوگوی قبلی
                if ($setting->logo_path) {
                    Storage::disk('public')->delete($setting->logo_path);
                }

                $validated['logo_path'] = $request->file('logo')
                    ->store('site-settings', 'public');
            }

            unset($validated['logo']);

            // بروزرسانی تنظیمات
            $setting->update($validated);

            return $setting->fresh();
        });

        return ApiResponse::success(
            $setting->toPublicArray(),
            'تنظیمات با موفقیت ذخیره شد.'
        );
    }

    /**
     * دریافت تنظیمات سایت در پنل مدیریت
     */
    public function get_data(): JsonResponse
    {
        $setting = SiteSetting::current();

        return ApiResponse::success(
            $setting->toPublicArray()
        );
    }
}
