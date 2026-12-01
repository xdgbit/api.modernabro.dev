<?php

namespace App\Http\Controllers\Api\Public;

use Illuminate\Http\Request;
use App\Models\Service\Service;
use Illuminate\Http\JsonResponse;
use App\Enums\ServiceRequestStatus;
use App\Services\CaptchaService;
use App\Http\Controllers\Controller;
use App\Models\Service\ServiceRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Cache\LockTimeoutException;

class ServiceRequestController extends Controller
{
    public function store(Request $request, CaptchaService $captcha): JsonResponse
    {
        // Honeypot: ربات‌ها این فیلد را پر می‌کنند؛ وانمود به موفقیت می‌کنیم و ذخیره نمی‌کنیم
        if ($request->filled('website'))
        {
            return response()->json(['message' => 'ok'], 201);
        }

        $request->merge([
            'phone' => $this->normalizePhone((string)$request->input('phone', '')),
        ]);

        $data = $request->validate([
            'serviceSlug'   => ['required', 'string', 'max:191', 'exists:services,slug'],
            'name'          => ['required', 'string', 'max:100'],
            'phone'         => ['required', 'string', 'regex:/^09\d{9}$/'],
            'message'       => ['nullable', 'string', 'max:2000'],
            'captcha_token' => ['required', 'string', 'size:64'],
            'captcha_code'  => ['required', 'string', 'min:1', 'max:10'],
        ], [
            'captcha_token.required' => 'کپچا نامعتبر است. آن را بازآوری کنید.',
            'captcha_token.size'     => 'کپچا نامعتبر است. آن را بازآوری کنید.',
            'captcha_code.required'  => 'لطفاً کد امنیتی را وارد کنید.',
            'captcha_code.max'       => 'کد امنیتی نامعتبر است.',
        ]);

        // بررسی کپچا (بعد از اعتبارسنجی فیلدها، قبل از ذخیره)
        try
        {
            $result = $captcha->verify($data['captcha_token'], $data['captcha_code']);
        }
        /** @noinspection PhpRedundantCatchClauseInspection */
        catch (LockTimeoutException)
        {
            throw ValidationException::withMessages([
                'captcha_code' => ['سیستم مشغول است. لطفاً دوباره تلاش کنید.'],
            ]);
        }

        if (!$result['success'])
        {
            throw ValidationException::withMessages([
                'captcha_code' => [$result['message']],
            ]);
        }

        $service = Service::where('slug', $data['serviceSlug'])->firstOrFail();

        ServiceRequest::create([
            'service_id'   => $service->id,
            'service_slug' => $service->slug,
            'name'         => trim($data['name']),
            'phone'        => $data['phone'],
            'message'      => isset($data['message']) ? trim($data['message']) : null,
            'status'       => ServiceRequestStatus::New,
            'ip_address'   => $request->ip(),
            'user_agent'   => mb_substr((string)$request->userAgent(), 0, 255),
        ]);
        if ($service->sms_notify_enabled)
        {
            //todo send Sms
        }

        return response()->json(['message' => 'ok'], 201);
    }

    private function normalizePhone(string $value): string
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $value = str_replace(array_merge($persian, $arabic), array_merge($english, $english), $value);

        return preg_replace('/\s+/', '', $value) ?? '';
    }
}