<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\ApiResponse;
use App\Models\SmsTemplate;
use Illuminate\Http\Request;
use Throwable;

class SmsTemplateController extends Controller
{
    /**
     * دریافت قالب‌های پیامکی
     */
    public function getData()
    {
        $templates = SmsTemplate::query()
            ->orderBy('id')
            ->get([
                'id',
                'name',
                'title',
                'body',
                'sms_ir_template_id',
                'melipayamak_body_id',
                'is_active',
            ]);

        return ApiResponse::success([
            'templates' => $templates,
        ]);
    }

    /**
     * افزودن قالب جدید
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9_]*$/',
                'unique:sms_templates,name',
            ],
            'title'               => ['required', 'string', 'max:255'],
            'body'                => ['required', 'string', 'max:5000'],
            'sms_ir_template_id'  => ['nullable', 'string', 'max:100'],
            'melipayamak_body_id' => ['nullable', 'string', 'max:100'],
            'is_active'           => ['required', 'boolean'],
        ], $this->messages());

        try
        {
            $template = SmsTemplate::create($validated);

            return ApiResponse::success(
                ['template' => $template],
                'قالب پیامکی با موفقیت اضافه شد.'
            );
        } catch (Throwable $exception)
        {
            report($exception);

            return ApiResponse::error(
                'خطا در افزودن قالب پیامکی.',
                null,
                500
            );
        }
    }

    /**
     * ویرایش قالب (نام ثابت قابل تغییر نیست)
     */
    public function update(Request $request, SmsTemplate $smsTemplate)
    {
        $validated = $request->validate([
            'title'               => ['required', 'string', 'max:255'],
            'body'                => ['required', 'string', 'max:5000'],
            'sms_ir_template_id'  => ['nullable', 'string', 'max:100'],
            'melipayamak_body_id' => ['nullable', 'string', 'max:100'],
            'is_active'           => ['required', 'boolean'],
        ], $this->messages());

        try
        {
            $smsTemplate->update($validated);

            return ApiResponse::success(
                ['template' => $smsTemplate->fresh()],
                'قالب پیامکی با موفقیت ویرایش شد.'
            );
        } catch (Throwable $exception)
        {
            report($exception);

            return ApiResponse::error(
                'خطا در ویرایش قالب پیامکی.',
                null,
                500
            );
        }
    }

    /**
     * حذف قالب
     */
    public function destroy(SmsTemplate $smsTemplate)
    {
        try
        {
            $smsTemplate->delete();

            return ApiResponse::success(
                null,
                'قالب پیامکی با موفقیت حذف شد.'
            );
        } catch (Throwable $exception)
        {
            report($exception);

            return ApiResponse::error(
                'خطا در حذف قالب پیامکی.',
                null,
                500
            );
        }
    }

    private function messages(): array
    {
        return [
            'name.required'      => 'نام قالب الزامی است.',
            'name.regex'         => 'نام قالب باید با حروف انگلیسی کوچک شروع شود و فقط شامل حروف کوچک، عدد و زیرخط باشد.',
            'name.unique'        => 'این نام قالب قبلاً ثبت شده است.',
            'title.required'     => 'عنوان قالب الزامی است.',
            'body.required'      => 'متن پیامک الزامی است.',
            'body.max'           => 'متن پیامک نباید بیشتر از ۵۰۰۰ کاراکتر باشد.',
            'is_active.required' => 'وضعیت قالب مشخص نشده است.',
        ];
    }
}
