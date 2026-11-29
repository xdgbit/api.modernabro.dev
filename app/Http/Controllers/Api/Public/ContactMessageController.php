<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    /**
     * ثبت پیام تماس از فرم سایت
     * POST /api/v1/contact
     */
    public function submit(Request $request): JsonResponse
    {
        // نرمال‌سازی ورودی قبل از اعتبارسنجی
        $request->merge([
            'name'    => trim((string)$request->input('name')),
            'mobile'  => $this->normalizeMobile($request->input('mobile')),
            'subject' => trim((string)$request->input('subject')),
            'service' => trim((string)$request->input('service')),
            'message' => trim((string)$request->input('message')),
        ]);

        $validated = $request->validate(
            [
                'name'    => ['required', 'string', 'min:3', 'max:100'],
                'mobile'  => ['required', 'regex:/^09\d{9}$/'],
                'subject' => ['required', 'string', 'min:3', 'max:150'],
                'service' => ['nullable', 'string', 'max:150'],
                'message' => ['required', 'string', 'min:10', 'max:3000'],
            ],
            [
                'name.required' => 'نام و نام خانوادگی را وارد کنید.',
                'name.string'   => 'نام و نام خانوادگی معتبر نیست.',
                'name.min'      => 'نام و نام خانوادگی باید حداقل ۳ کاراکتر باشد.',
                'name.max'      => 'نام و نام خانوادگی نباید بیشتر از ۱۰۰ کاراکتر باشد.',

                'mobile.required' => 'شماره موبایل را وارد کنید.',
                'mobile.regex'    => 'شماره موبایل معتبر نیست. نمونه: 09121234567',

                'subject.required' => 'موضوع پیام را وارد کنید.',
                'subject.string'   => 'موضوع پیام معتبر نیست.',
                'subject.min'      => 'موضوع پیام باید حداقل ۳ کاراکتر باشد.',
                'subject.max'      => 'موضوع پیام نباید بیشتر از ۱۵۰ کاراکتر باشد.',

                'service.string' => 'نوع خدمت معتبر نیست.',
                'service.max'    => 'نوع خدمت نباید بیشتر از ۱۵۰ کاراکتر باشد.',

                'message.required' => 'متن پیام را وارد کنید.',
                'message.string'   => 'متن پیام معتبر نیست.',
                'message.min'      => 'متن پیام باید حداقل ۱۰ کاراکتر باشد.',
                'message.max'      => 'متن پیام نباید بیشتر از ۳۰۰۰ کاراکتر باشد.',
            ]
        );

        ContactMessage::create([
            'full_name'    => strip_tags($validated['name']),
            'mobile'       => $validated['mobile'],
            'subject'      => strip_tags($validated['subject']),
            'service'      => strip_tags($validated['service'] ?? '') ?: null,
            'message'      => strip_tags($validated['message']),
            'is_read'      => false,
            'submitted_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'پیام شما با موفقیت ارسال شد. در اسرع وقت با شما تماس می‌گیریم.',
            'data'    => null,
            'errors'  => null,
        ], 201);
    }

    /**
     * تبدیل ارقام فارسی/عربی به انگلیسی و یکسان‌سازی پیش‌شماره
     * (+98 / 0098 / 98 / 9xxxxxxxxx  ->  09xxxxxxxxx)
     */
    private function normalizeMobile(?string $value): string
    {
        $value = strtr((string)$value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        $value = preg_replace('/[\s\-()]/', '', $value);

        if (str_starts_with($value, '+98'))
        {
            $value = '0' . substr($value, 3);
        }
        elseif (str_starts_with($value, '0098'))
        {
            $value = '0' . substr($value, 4);
        }
        elseif (str_starts_with($value, '98') && strlen($value) === 12)
        {
            $value = '0' . substr($value, 2);
        }
        elseif (str_starts_with($value, '9') && strlen($value) === 10)
        {
            $value = '0' . $value;
        }

        return $value;
    }
}