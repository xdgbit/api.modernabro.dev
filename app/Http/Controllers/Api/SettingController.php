<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingRequest;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    // عمومی: برای فرانت‌اند، با کش
    public function public(): JsonResponse
    {
        $data = Cache::remember(
            SiteSetting::CACHE_KEY,
            now()->addHour(),
            fn () => SiteSetting::current()->toPublicArray(),
        );

        return response()->json($data);
    }
//
//    // ادمین: خواندن کامل برای فرم پنل
//    public function adminShow(): JsonResponse
//    {
//        $setting = SiteSetting::current();
//
//        return response()->json([
//            'data' => array_merge($setting->toArray(), [
//                'logo_url' => $setting->logo_path
//                    ? Storage::disk('public')->url($setting->logo_path)
//                    : null,
//            ]),
//        ]);
//    }
//
//    // ادمین: ویرایش
//    public function adminUpdate(UpdateSiteSettingRequest $request): JsonResponse
//    {
//        $setting = SiteSetting::current();
//        $data = $request->validated();
//
//        // حذف و آپلود لوگو
//        unset($data['logo'], $data['remove_logo']);
//
//        if ($request->boolean('remove_logo') && $setting->logo_path) {
//            Storage::disk('public')->delete($setting->logo_path);
//            $data['logo_path'] = null;
//        }
//
//        if ($request->hasFile('logo')) {
//            if ($setting->logo_path) {
//                Storage::disk('public')->delete($setting->logo_path);
//            }
//            $data['logo_path'] = $request->file('logo')->store('settings', 'public');
//        }
//
//        $setting->update($data);
//
//        return response()->json([
//            'message' => 'تنظیمات ذخیره شد.',
//            'data'    => $setting->fresh()->toPublicArray(),
//        ]);
//    }
}