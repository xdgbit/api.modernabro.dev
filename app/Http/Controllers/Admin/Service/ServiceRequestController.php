<?php

namespace App\Http\Controllers\Admin\Service;

use App\Enums\ServiceRequestStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Service\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceRequestController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Stats
    |--------------------------------------------------------------------------
    */

    public function stats()
    {
        // یک کوئری گروهی به‌جای چند COUNT جدا
        $counts = ServiceRequest::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $count = fn (ServiceRequestStatus $status) => (int) ($counts[$status->value] ?? 0);

        return ApiResponse::success([
            'total'     => (int) $counts->sum(),
            'new'       => $count(ServiceRequestStatus::New),
            'contacted' => $count(ServiceRequestStatus::Contacted),
            'done'      => $count(ServiceRequestStatus::Done),
            'cancelled' => $count(ServiceRequestStatus::Cancelled),
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Datatable
    |--------------------------------------------------------------------------
    */

    public function datatable(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $length = min(max(1, (int) $request->input('length', 10)), 100);

        $allowedColumns = ['id', 'name', 'phone', 'status', 'created_at'];
        $column = in_array($request->input('column_name'), $allowedColumns, true)
            ? $request->input('column_name')
            : 'id';

        $query = ServiceRequest::query()->with('service:id,title');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('service_slug', 'like', "%{$search}%")
                    ->orWhereHas('service', function ($s) use ($search) {
                        $s->where('title', 'like', "%{$search}%");
                    });
            });
        }

        if (in_array($status, ServiceRequestStatus::values(), true)) {
            $query->where('status', $status);
        }

        $requests = $query
            ->orderBy($column, $dir)
            ->paginate($length);

        $requests->getCollection()->transform(
            fn (ServiceRequest $serviceRequest) => $this->transformRow($serviceRequest)
        );

        return ApiResponse::success($requests);
    }


    /*
    |--------------------------------------------------------------------------
    | Show / Update / Delete
    |--------------------------------------------------------------------------
    */

    public function show(ServiceRequest $serviceRequest)
    {
        $serviceRequest->load('service:id,title');

        return ApiResponse::success($this->transformDetail($serviceRequest));
    }

    public function update(Request $request, ServiceRequest $serviceRequest)
    {
        $validated = $request->validate([
            'status'     => ['required', Rule::enum(ServiceRequestStatus::class)],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $serviceRequest->update($validated);
        $serviceRequest->load('service:id,title');

        return ApiResponse::success(
            $this->transformDetail($serviceRequest),
            'درخواست با موفقیت بروزرسانی شد.'
        );
    }

    public function destroy(ServiceRequest $serviceRequest)
    {
        // soft delete (چون trait SoftDeletes روی مدل است)
        $serviceRequest->delete();

        return ApiResponse::success(null, 'درخواست با موفقیت حذف شد.');
    }


    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function statusValue($status): string
    {
        return $status instanceof ServiceRequestStatus
            ? $status->value
            : (string) $status;
    }

    private function transformRow(ServiceRequest $serviceRequest): array
    {
        return [
            'id'           => $serviceRequest->id,
            'name'         => $serviceRequest->name,
            'phone'        => $serviceRequest->phone,
            'message'      => $serviceRequest->message,
            'status'       => $this->statusValue($serviceRequest->status),
            'service_slug' => $serviceRequest->service_slug,
            'service'      => $serviceRequest->service
                ? [
                    'id'    => $serviceRequest->service->id,
                    'title' => $serviceRequest->service->title,
                ]
                : null,
            'created_at'   => $serviceRequest->created_at?->toIso8601String(),
        ];
    }

    private function transformDetail(ServiceRequest $serviceRequest): array
    {
        return $this->transformRow($serviceRequest) + [
                'admin_note' => $serviceRequest->admin_note,
                'ip_address' => $serviceRequest->ip_address,
                'user_agent' => $serviceRequest->user_agent,
            ];
    }
}