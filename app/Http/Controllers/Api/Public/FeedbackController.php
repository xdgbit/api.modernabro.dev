<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Services\CaptchaService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FeedbackController extends Controller
{
    /**
     * ثبت انتقاد/پیشنهاد/گزارش مشکل توسط مشتری.
     * پیام در وضعیت pending ذخیره می‌شود و تا تایید ادمین نمایش داده نمی‌شود.
     */

    public function store(Request $request, CaptchaService $captcha): JsonResponse
    {
        // فقط ارقام شماره را نگه می‌داریم (فاصله و خط تیره حذف می‌شود)
        $request->merge([
            'mobile' => preg_replace('/\D/', '', (string) $request->input('mobile')),
        ]);

        $data = $request->validate([
            'type'          => ['required', 'string', 'in:' . implode(',', Feedback::TYPES)],
            'anonymous'     => ['required', 'boolean'],
            'name'          => ['exclude_if:anonymous,true', 'required', 'string', 'min:3', 'max:100'],
            'mobile'        => ['required', 'regex:/^09\d{9}$/'],
            'message'       => ['required', 'string', 'min:10', 'max:2000'],
            'captcha_token' => ['required', 'string', 'size:64'],
            'captcha_code'  => ['required', 'string', 'min:1', 'max:10'],
        ], [
            'name.required'          => 'نام و نام خانوادگی الزامی است.',
            'name.min'               => 'نام و نام خانوادگی باید حداقل ۳ کاراکتر باشد.',
            'mobile.regex'           => 'شماره موبایل معتبر وارد کنید. نمونه: 09121234567',
            'message.min'            => 'متن پیام باید حداقل ۱۰ کاراکتر باشد.',
            'message.max'            => 'متن پیام نباید بیشتر از ۲۰۰۰ کاراکتر باشد.',
            'captcha_token.required' => 'کپچا نامعتبر است. آن را بازآوری کنید.',
            'captcha_token.size'     => 'کپچا نامعتبر است. آن را بازآوری کنید.',
            'captcha_code.required'  => 'لطفاً کد امنیتی را وارد کنید.',
            'captcha_code.max'       => 'کد امنیتی نامعتبر است.',
        ]);

        // بررسی کپچا (بعد از اعتبارسنجی فیلدها، قبل از ذخیره)
        try {
            $result = $captcha->verify($data['captcha_token'], $data['captcha_code']);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'captcha_code' => ['سیستم مشغول است. لطفاً دوباره تلاش کنید.'],
            ]);
        }

        if (! $result['success']) {
            throw ValidationException::withMessages([
                'captcha_code' => [$result['message']],
            ]);
        }

        Feedback::create([
            'type'       => $data['type'],
            'anonymous'  => $data['anonymous'],
            'name'       => $data['anonymous'] ? null : ($data['name'] ?? null),
            'mobile'     => $data['mobile'],
            'message'    => $data['message'],
            'status'     => Feedback::STATUS_PENDING,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'پیام شما ثبت شد و پس از بررسی نمایش داده می‌شود.',
        ], 201);
    }
    /**
     * لیست عمومی: فقط پیام‌های تاییدشده، بدون شماره موبایل و IP.
     */
    public function publicList(Request $request): JsonResponse
    {
        $limit = min(max((int) $request->query('limit', 20), 1), 50);

        $items = Feedback::approved()
            ->latest('approved_at')
            ->limit($limit)
            ->get()
            ->map(fn (Feedback $f) => [
                'id'         => $f->id,
                'type'       => $f->type,
                'name'       => $f->publicName(),
                'message'    => $f->message,
                'created_at' => $f->approved_at ?? $f->created_at,
            ]);

        return response()->json(['data' => $items]);
    }
}