<?php

namespace App\Http\Requests\Admin\Service;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateServiceSmsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sms_notify_enabled'     => ['required', 'boolean'],
            'sms_phone_type'         => ['required_if:sms_notify_enabled,true', 'in:support,custom'],
            'sms_notification_phone' => ['nullable', 'required_if:sms_phone_type,custom', 'regex:/^09\d{9}$/'],
        ];
    }
}
