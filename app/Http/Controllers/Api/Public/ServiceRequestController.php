<?php

namespace App\Http\Controllers\Api\Public;

use App\Enums\ServiceRequestStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendUltraFastSMS;
use App\Models\Service\Service;
use App\Models\Service\ServiceCategory;
use App\Models\Service\ServiceRequest;
use App\Models\SiteSetting;
use App\Services\CaptchaService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ServiceRequestController extends Controller
{
    public function store(Request $request, CaptchaService $captcha): JsonResponse
    {
        // Honeypot
        if ($request->filled('website'))
        {
            return response()->json(['message' => 'ok'], 201);
        }

        // پشتیبانی از full_name
        if (!$request->filled('name') && $request->filled('full_name'))
        {
            $request->merge([
                'name' => $request->input('full_name'),
            ]);
        }

        // یکسان‌سازی شماره موبایل
        $request->merge([
            'phone' => $this->normalizePhone(
                (string)$request->input('phone', '')
            ),
        ]);

        // اعتبارسنجی
        $data = $request->validate([
            'request_type'  => [
                'nullable',
                'string',
                'max:191',
                'exists:service_categories,slug',
            ],
            'category_id'   => [
                'nullable',
                'integer',
                'exists:service_categories,id',
            ],
            'serviceSlug'   => [
                'nullable',
                'string',
                'max:191',
                'exists:services,slug',
            ],
            'name'          => ['required', 'string', 'max:100'],
            'phone'         => ['required', 'string', 'regex:/^09\d{9}$/'],
            'address'       => ['required', 'string', 'max:2000'],
            'message'       => ['nullable', 'string', 'max:2000'],
            'website'       => ['nullable', 'string'],
            'captcha_token' => ['required', 'string', 'size:64'],
            'captcha_code'  => ['required', 'string', 'min:1', 'max:10'],
        ]);

        // باید حداقل یکی از دسته‌بندی یا خدمت مشخص باشد
        if (
            empty($data['request_type']) &&
            empty($data['category_id']) &&
            empty($data['serviceSlug'])
        )
        {
            throw ValidationException::withMessages([
                'request_type' => [
                    'دسته‌بندی یا خدمت موردنظر مشخص نشده است.',
                ],
            ]);
        }

        // بررسی کپچا
        try
        {
            $result = $captcha->verify(
                $data['captcha_token'],
                $data['captcha_code']
            );
        } catch (LockTimeoutException)
        {
            throw ValidationException::withMessages([
                'captcha_code' => [
                    'سیستم مشغول است. لطفاً دوباره تلاش کنید.',
                ],
            ]);
        }

        if (!$result['success'])
        {
            throw ValidationException::withMessages([
                'captcha_code' => [$result['message']],
            ]);
        }

        // تعیین خدمت و دسته‌بندی
        $service = null;
        $category = null;

        $serviceSlug = null;
        $requestType = null;
        $serviceName = 'درخواست خدمات';

        if (!empty($data['serviceSlug']))
        {
            // درخواست برای خدمت مشخص
            $service = Service::with('category')
                ->where('slug', $data['serviceSlug'])
                ->firstOrFail();

            $serviceSlug = $service->slug;
            $requestType = $service->category?->slug;
            $category = $service->category;

            $serviceName = $service->title;
        }
        else
        {
            // درخواست برای دسته‌بندی
            if (!empty($data['request_type']))
            {
                $category = ServiceCategory::where(
                    'slug',
                    $data['request_type']
                )->firstOrFail();
            }
            elseif (!empty($data['category_id']))
            {
                $category = ServiceCategory::findOrFail(
                    $data['category_id']
                );
            }

            if ($category)
            {
                $requestType = $category->slug;
                $serviceName = $category->title;
                $serviceSlug = $requestType;
            }
        }

        $name = trim($data['name']);
        $phone = $data['phone'];

        // ثبت درخواست
        $serviceRequest = ServiceRequest::create([
            'service_id'   => $service?->id,
            'service_slug' => $serviceSlug,
            'request_type' => $requestType,
            'name'         => $name,
            'phone'        => $phone,
            'address'      => trim($data['address']),
            'message'      => isset($data['message'])
                ? trim($data['message'])
                : null,
            'status'       => ServiceRequestStatus::New,
            'ip_address'   => $request->ip(),
            'user_agent'   => mb_substr(
                (string)$request->userAgent(),
                0,
                255
            ),
        ]);

        /*
         * تعیین تنظیمات پیامک:
         * درخواست خدمت: تنظیمات Service
         * درخواست دسته‌بندی: تنظیمات ServiceCategory
         */
        $smsSettings = $service ?? $category;

        // ارسال پیامک فقط در صورت فعال بودن
        if ($smsSettings && $smsSettings->sms_notify_enabled)
        {
            $adminPhone = '';

            if ($smsSettings->sms_phone_type === 'support')
            {
                // شماره پشتیبانی سایت
                $adminPhone = $this->normalizePhone((string)SiteSetting::current()->contact_phone);
            }
            elseif ($smsSettings->sms_phone_type === 'custom')
            {
                // شماره اختصاصی خدمت یا دسته‌بندی
                $adminPhone = $this->normalizePhone((string)$smsSettings->sms_notification_phone);
            }

            if ($adminPhone !== '')
            {
                try
                {
                    $job = new SendUltraFastSMS(
                        [
                            'ServiceName' => $serviceName,
                            'Name'        => $name,
                            'Mobile'      => $phone,
                        ],
                        $adminPhone,
                        'request_confirmation_to_admin'
                    );

                    dispatch($job)->onQueue('sms_default');

                } catch (\Throwable $e)
                {
                    Log::error('SMS job dispatch failed', [
                        'request_id' => $serviceRequest->id,
                        'recipient'  => $adminPhone,
                        'error'      => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json(['message' => 'ok'], 201);
    }

    /**
     * یکسان‌سازی ارقام فارسی و عربی و حذف فاصله‌ها
     */
    private function normalizePhone(string $value): string
    {
        $persian = [
            '۰', '۱', '۲', '۳', '۴',
            '۵', '۶', '۷', '۸', '۹',
        ];

        $arabic = [
            '٠', '١', '٢', '٣', '٤',
            '٥', '٦', '٧', '٨', '٩',
        ];

        $english = [
            '0', '1', '2', '3', '4',
            '5', '6', '7', '8', '9',
        ];

        $value = str_replace(
            array_merge($persian, $arabic),
            array_merge($english, $english),
            $value
        );

        return preg_replace('/\s+/', '', $value) ?? '';
    }
}
