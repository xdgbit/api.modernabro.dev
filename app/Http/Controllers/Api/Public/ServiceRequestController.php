<?php

namespace App\Http\Controllers\Api\Public;

use App\Enums\ServiceRequestStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendUltraFastSMS;
use App\Models\Service\Service;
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
        if ($request->filled('website')) {
            return response()->json(['message' => 'ok'], 201);
        }

        // پشتیبانی از full_name در فرم فرانت‌اند
        if (!$request->filled('name') && $request->filled('full_name')) {
            $request->merge([
                'name' => $request->input('full_name'),
            ]);
        }

        $requestType = $request->input('request_type', ServiceRequest::TYPE_GENERAL);

        $request->merge([
            'request_type' => $requestType,
            'phone' => $this->normalizePhone((string) $request->input('phone', '')),
        ]);

        $data = $request->validate([
            'request_type' => [
                'required',
                'string',
                'in:general,emergency,leakage_detection,free_service',
            ],
            'serviceSlug' => [
                'required_if:request_type,general',
                'nullable',
                'string',
                'max:191',
                'exists:services,slug',
            ],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'address' => [
                'required_unless:request_type,general',
                'nullable',
                'string',
                'max:2000',
            ],
            'message' => ['nullable', 'string', 'max:2000'],
            'captcha_token' => ['required', 'string', 'size:64'],
            'captcha_code' => ['required', 'string', 'min:1', 'max:10'],
        ], [
            'serviceSlug.required_if' => 'لطفاً خدمت موردنظر را انتخاب کنید.',
            'serviceSlug.exists' => 'خدمت انتخاب‌شده معتبر نیست.',
            'name.required' => 'وارد کردن نام الزامی است.',
            'phone.required' => 'وارد کردن شماره تماس الزامی است.',
            'phone.regex' => 'شماره تماس معتبر نیست.',
            'address.required_unless' => 'وارد کردن آدرس الزامی است.',
            'captcha_token.required' => 'کپچا نامعتبر است. آن را بازآوری کنید.',
            'captcha_token.size' => 'کپچا نامعتبر است. آن را بازآوری کنید.',
            'captcha_code.required' => 'لطفاً کد امنیتی را وارد کنید.',
            'captcha_code.max' => 'کد امنیتی نامعتبر است.',
        ]);

        // بررسی کپچا
        try {
            $result = $captcha->verify(
                $data['captcha_token'],
                $data['captcha_code']
            );
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'captcha_code' => ['سیستم مشغول است. لطفاً دوباره تلاش کنید.'],
            ]);
        }

        if (!$result['success']) {
            throw ValidationException::withMessages([
                'captcha_code' => [$result['message']],
            ]);
        }

        // تعیین خدمت و شناسه آن
        $service = null;

        if ($data['request_type'] === ServiceRequest::TYPE_GENERAL) {
            $service = Service::where('slug', $data['serviceSlug'])->firstOrFail();

            $serviceSlug = $service->slug;
        } else {
            $serviceSlug = match ($data['request_type']) {
                ServiceRequest::TYPE_EMERGENCY => 'emergency',
                ServiceRequest::TYPE_LEAKAGE_DETECTION => 'leakage-detection',
                ServiceRequest::TYPE_FREE_SERVICE => 'free-service',
            };
        }

        $name = trim($data['name']);
        $phone = $data['phone'];

        // ثبت درخواست
        $serviceRequest = ServiceRequest::create([
            'service_id' => $service?->id,
            'service_slug' => $serviceSlug,
            'request_type' => $data['request_type'],
            'name' => $name,
            'phone' => $phone,
            'address' => isset($data['address'])
                ? trim($data['address'])
                : null,
            'message' => isset($data['message'])
                ? trim($data['message'])
                : null,
            'status' => ServiceRequestStatus::New,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);

        // ارسال پیامک به شماره مدیریت از تنظیمات سایت
        $adminPhone = $this->normalizePhone(
            (string) SiteSetting::current()->contact_phone
        );

        if ($adminPhone !== '') {
            try {
                $serviceName = $service?->title ?? match ($data['request_type']) {
                        ServiceRequest::TYPE_EMERGENCY => 'اتفاقات آب فوری',
                        ServiceRequest::TYPE_LEAKAGE_DETECTION => 'تشخیص ترکیدگی و نم‌زدگی',
                        ServiceRequest::TYPE_FREE_SERVICE => 'درخواست خدمات رایگان',
                        default => 'درخواست خدمات',
                    };

                $job = new SendUltraFastSMS(
                    [
                        'ServiceName' => $serviceName,
                        'Name' => $name,
                        'Mobile' => $phone,
                    ],
                    $adminPhone,
                    'request_confirmation_to_admin'
                );

                dispatch($job)->onQueue('sms_default');
            } catch (\Throwable $e) {
                Log::error('SMS job dispatch failed', [
                    'request_id' => $serviceRequest->id,
                    'recipient' => $adminPhone,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json(['message' => 'ok'], 201);
    }

    private function normalizePhone(string $value): string
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $value = str_replace(
            array_merge($persian, $arabic),
            array_merge($english, $english),
            $value
        );

        return preg_replace('/\s+/', '', $value) ?? '';
    }
}