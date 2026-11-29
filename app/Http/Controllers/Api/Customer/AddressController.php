<?php

namespace App\Http\Controllers\Api\Customer;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Location\City;
use App\Models\User\Customer\UserCustomer;
use App\Models\User\Customer\UserCustomerAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddressController extends Controller
{
    /* ======================================================
       List my addresses
    ====================================================== */

    public function index(Request $request)
    {
        $customer = $this->customer($request);

        $addresses = $customer->addresses()
            ->with(['province:id,title', 'city:id,title'])
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get()
            ->map(fn (UserCustomerAddress $a) => $this->transform($a));

        return ApiResponse::success([
            'addresses' => $addresses,
        ]);
    }

    /* ======================================================
       Create address
    ====================================================== */

    public function store(Request $request)
    {
        $customer = $this->customer($request);
        $data = $this->validated($request);

        $address = DB::transaction(function () use ($customer, $data) {
            $hasAddresses = $customer->addresses()->exists();

            // اولین آدرس همیشه پیش‌فرض است
            $isDefault = $data['is_default'] || !$hasAddresses;

            if ($isDefault) {
                $customer->addresses()->update(['is_default' => false]);
            }

            return $customer->addresses()->create([
                ...$data,
                'is_default' => $isDefault,
            ]);
        });

        return ApiResponse::success([
            'address' => $this->transform($address->load(['province:id,title', 'city:id,title'])),
        ]);
    }

    /* ======================================================
       Update address
    ====================================================== */

    public function update(Request $request, UserCustomerAddress $address)
    {
        $customer = $this->customer($request);
        $this->ensureOwnership($customer, $address);

        $data = $this->validated($request);

        // وضعیت پیش‌فرض فقط از طریق setDefault تغییر می‌کند
        unset($data['is_default']);

        $address->update($data);

        return ApiResponse::success([
            'address' => $this->transform($address->fresh(['province:id,title', 'city:id,title'])),
        ]);
    }

    /* ======================================================
       Set default address
    ====================================================== */

    public function setDefault(Request $request, UserCustomerAddress $address)
    {
        $customer = $this->customer($request);
        $this->ensureOwnership($customer, $address);

        DB::transaction(function () use ($customer, $address) {
            $customer->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return ApiResponse::success([
            'address' => $this->transform($address->fresh(['province:id,title', 'city:id,title'])),
        ]);
    }

    /* ======================================================
       Delete address
    ====================================================== */

    public function destroy(Request $request, UserCustomerAddress $address)
    {
        $customer = $this->customer($request);
        $this->ensureOwnership($customer, $address);

        DB::transaction(function () use ($customer, $address) {
            $wasDefault = (bool) $address->is_default;

            $address->delete();

            if ($wasDefault) {
                $this->ensureDefaultExists($customer);
            }
        });

        return ApiResponse::success([
            'deleted' => true,
        ]);
    }

    /* ======================================================
       Helpers
    ====================================================== */

    private function customer(Request $request): UserCustomer
    {
        /** @var UserCustomer $customer */
        $customer = $request->user();
        return $customer;
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title'           => ['nullable', 'string', 'max:100'],
            'receiver_name'   => ['nullable', 'string', 'max:150'],
            'receiver_mobile' => ['nullable', 'string', 'regex:/^09\d{9}$/'],
            'province_id'     => ['nullable', 'integer', 'exists:provinces,id'],
            'city_id'         => ['nullable', 'integer', 'exists:cities,id'],
            'address'         => ['required', 'string', 'max:1000'],
            'postal_code'     => ['nullable', 'digits:10'],
            'is_default'      => ['sometimes', 'boolean'],
        ], [
            'receiver_mobile.regex' => 'شماره موبایل گیرنده معتبر نیست.',
            'postal_code.digits'    => 'کد پستی باید ۱۰ رقم باشد.',
        ]);

        $data['is_default'] = (bool) ($data['is_default'] ?? false);

        // شهر باید متعلق به استان انتخاب‌شده باشد
        if (!empty($data['city_id'])) {
            $cityOk = City::query()
                ->whereKey($data['city_id'])
                ->when(
                    !empty($data['province_id']),
                    fn ($q) => $q->where('province_id', $data['province_id'])
                )
                ->exists();

            if (!$cityOk) {
                throw ValidationException::withMessages([
                    'city_id' => ['شهر انتخاب‌شده با استان مطابقت ندارد.'],
                ]);
            }
        }

        // رشته‌های خالی به null تبدیل شوند
        foreach (['title', 'receiver_name', 'receiver_mobile', 'postal_code'] as $key) {
            if (isset($data[$key]) && trim($data[$key]) === '') {
                $data[$key] = null;
            }
        }

        $data['address'] = trim($data['address']);

        return $data;
    }

    private function ensureOwnership(UserCustomer $customer, UserCustomerAddress $address): void
    {
        // آدرس دیگران برای مشتری 404 است
        abort_if($address->customer_id !== $customer->id, 404);
    }

    private function ensureDefaultExists(UserCustomer $customer): void
    {
        if ($customer->addresses()->where('is_default', true)->exists()) {
            return;
        }

        $latest = $customer->addresses()->latest('id')->first();

        if ($latest) {
            $latest->update(['is_default' => true]);
        }
    }

    private function transform(UserCustomerAddress $address): array
    {
        return [
            'id'              => $address->id,
            'title'           => $address->title,
            'receiver_name'   => $address->receiver_name,
            'receiver_mobile' => $address->receiver_mobile,
            'province_id'     => $address->province_id,
            'city_id'         => $address->city_id,
            'province'        => $address->province?->title,
            'city'            => $address->city?->title,
            'address'         => $address->address,
            'postal_code'     => $address->postal_code,
            'is_default'      => (bool) $address->is_default,
        ];
    }
}