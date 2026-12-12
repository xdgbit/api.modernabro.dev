<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\SmsProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SmsProviderController extends Controller
{
    public function getData()
    {
        SmsProvider::initializeProviders();

        return ApiResponse::success([
            'providers'       => $this->getProvidersData(),
            'active_provider' => SmsProvider::where('is_active', true)
                ->value('provider'),
        ], 'اطلاعات پنل‌های پیامکی دریافت شد.');
    }

    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'providers' => ['required', 'array', 'size:2'],

            'providers.*.provider' => [
                'required',
                Rule::in(['sms_ir', 'melipayamak']),
            ],

            'providers.*.api_url' => [
                'nullable',
                'url',
                'max:500',
            ],

            'providers.*.api_key' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'providers.*.username' => [
                'nullable',
                'string',
                'max:255',
            ],

            'providers.*.password' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'providers.*.sender_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'active_provider' => [
                'required',
                Rule::in(['sms_ir', 'melipayamak']),
            ],
        ]);

        if ($validator->fails())
        {
            return ApiResponse::error(
                'اطلاعات ارسال‌شده معتبر نیست.',
                $validator->errors(),
                422
            );
        }

        $validated = $validator->validated();

        $providerKeys = collect($validated['providers'])
            ->pluck('provider')
            ->sort()
            ->values()
            ->all();

        if ($providerKeys !== ['melipayamak', 'sms_ir'])
        {
            return ApiResponse::error(
                'اطلاعات هر دو پنل باید ارسال شود.',
                null,
                422
            );
        }

        try
        {
            DB::transaction(function () use ($validated) {

                foreach ($validated['providers'] as $data)
                {

                    $provider = SmsProvider::where(
                        'provider',
                        $data['provider']
                    )->firstOrFail();

                    // تنظیمات عمومی
                    $provider->api_url = $data['api_url'] ?? null;
                    $provider->username = $data['username'] ?? null;

                    // شماره فرستنده فقط برای ملی پیامک
                    if ($data['provider'] === 'melipayamak')
                    {
                        $provider->sender_number =
                            $data['sender_number'] ?? null;
                    }

                    // ذخیره کلید API در صورت ورود مقدار جدید
                    if (filled($data['api_key'] ?? null))
                    {
                        $provider->api_key = $data['api_key'];
                    }

                    // ذخیره رمز ملی پیامک در صورت ورود مقدار جدید
                    if (
                        $data['provider'] === 'melipayamak' &&
                        filled($data['password'] ?? null)
                    )
                    {
                        $provider->password = $data['password'];
                    }

                    // انتخاب پنل فعال
                    $provider->is_active =
                        $data['provider'] === $validated['active_provider'];

                    $provider->save();
                }
            });

            return ApiResponse::success([
                'providers' => $this->getProvidersData(),

                'active_provider' => SmsProvider::where(
                    'is_active',
                    true
                )->value('provider'),

            ], 'تنظیمات پنل‌های پیامکی با موفقیت ذخیره شد.');

        } catch (\Throwable $e)
        {

            report($e);

            return ApiResponse::error(
                'ذخیره تنظیمات پنل‌های پیامکی انجام نشد.',
                null,
                500
            );
        }
    }

    private function getProvidersData()
    {
        return SmsProvider::query()
            ->orderBy('id')
            ->get()
            ->map(function ($provider) {

                $data = [
                    'id'           => $provider->id,
                    'provider'     => $provider->provider,
                    'title'        => $provider->title,
                    'api_url'      => $provider->api_url,
                    'has_api_key'  => filled($provider->api_key),
                    'has_password' => filled($provider->password),
                    'username'     => $provider->username,
                    'is_active'    => $provider->is_active,
                ];

                // اطلاعات اختصاصی ملی پیامک
                if ($provider->provider === 'melipayamak')
                {
                    $data['sender_number'] = $provider->sender_number;
                }

                return $data;
            });
    }
}
