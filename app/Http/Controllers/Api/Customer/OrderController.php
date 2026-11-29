<?php

namespace App\Http\Controllers\Api\Customer;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Classes\LFM;
use App\Models\Order\Order;
use App\Models\Product\Product;
use App\Models\User\Customer\UserCustomer;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /* ======================================================
       List my orders (صفحه‌بندی، پیش‌فرض ۵ تایی)
    ====================================================== */

    public function index(Request $request)
    {
        $customer = $this->customer($request);

        $perPage = min(max((int) $request->input('per_page', 5), 1), 50);

        $orders = Order::query()
            ->where('user_customer_id', $customer->id)
            ->withCount('items')
            ->latest('id')
            ->paginate($perPage);

        return ApiResponse::success([
            'orders' => collect($orders->items())
                ->map(fn (Order $order) => $this->transformRow($order))
                ->values()
                ->all(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page'    => $orders->lastPage(),
                'per_page'     => $orders->perPage(),
                'total'        => $orders->total(),
            ],
        ]);
    }

    /* ======================================================
       Show one of my orders (همراه با items و تصویر محصول)
    ====================================================== */

    public function show(Request $request, Order $order)
    {
        $customer = $this->customer($request);
        $this->ensureOwnership($customer, $order);

        // محصول حذف‌شده هم لود شود تا تصویر و نام snapshot از دست نرود
        $order->load([
            'items.product' => fn ($q) => $q->withTrashed()->with('files'),
        ]);

        return ApiResponse::success([
            'order' => $this->transformDetail($order),
        ]);
    }

    /* ======================================================
       Helpers
    ====================================================== */

    private function customer(Request $request): UserCustomer
    {
        /** @var UserCustomer $customer */
        $customer = $request->user();

        abort_unless($customer instanceof UserCustomer, 401);

        return $customer;
    }

    private function ensureOwnership(UserCustomer $customer, Order $order): void
    {
        // سفارش دیگران برای مشتری 404 است
        abort_if((int) $order->user_customer_id !== (int) $customer->id, 404);
    }

    /**
     * تصویر کاور محصول از فایل‌های لود شده (بدون کوئری اضافه)
     */
    private function productImage(?Product $product): ?string
    {
        if (!$product) {
            return null;
        }

        $file = $product->files->firstWhere('is_cover', true)
            ?? $product->files->first();

        return $file ? LFM::downloadLink($file->file_id, '404.jpg') : null;
    }

    private function transformRow(Order $order): array
    {
        return [
            'id'                => $order->id,
            'code'              => $order->code,
            'status'            => $order->status,
            'status_label'      => Order::STATUS_LABELS[$order->status] ?? $order->status,
            'payment_status'    => $order->payment_status,
            'receiver_name'     => $order->receiver_name,
            'items_count'       => $order->items_count,
            'total_amount'      => $order->total_amount,
            'jalali_created_at' => $order->jalali_created_at ?? null,
        ];
    }

    private function transformDetail(Order $order): array
    {
        return [
            'id'                => $order->id,
            'code'              => $order->code,
            'status'            => $order->status,
            'status_label'      => Order::STATUS_LABELS[$order->status] ?? $order->status,
            'payment_status'    => $order->payment_status,
            'jalali_created_at' => $order->jalali_created_at ?? null,
            'receiver_name'     => $order->receiver_name,
            'receiver_mobile'   => $order->receiver_mobile,
            'shipping_address'  => $order->shipping_address,
            'postal_code'       => $order->postal_code,
            'tracking_code'     => $order->tracking_code,
            'description'       => $order->description,
            'subtotal'          => $order->subtotal,
            'discount_amount'   => $order->discount_amount,
            'shipping_cost'     => $order->shipping_cost,
            'total_amount'      => $order->total_amount,
            'items'             => $order->items->map(fn ($item) => [
                'id'           => $item->id,
                'product_id'   => $item->product_id,
                'product_name' => $item->product_name,
                'product_sku'  => $item->product_sku,
                'image'        => $this->productImage($item->product),
                'unit_price'   => $item->unit_price,
                'sale_price'   => $item->sale_price,
                'quantity'     => $item->quantity,
                'total_price'  => $item->total_price,
            ])->values()->all(),
        ];
    }
}