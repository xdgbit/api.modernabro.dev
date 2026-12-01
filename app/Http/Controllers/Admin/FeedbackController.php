<?php

namespace App\Http\Controllers\Admin;

use App\Models\Feedback;
use App\Helpers\ApiResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class FeedbackController extends Controller
{
    private const TYPES = ['critique', 'suggestion', 'report'];
    private const STATUSES = ['pending', 'approved', 'rejected'];

    public function datatable(Request $request)
    {
        $search = trim((string)$request->input('search', ''));
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $length = max(1, min(100, (int)$request->input('length', 10)));
        $columnName = $request->input('column_name', 'created_at');

        $allowedColumns = ['id', 'name', 'type', 'status', 'created_at', 'approved_at'];
        $columnName = in_array($columnName, $allowedColumns, true) ? $columnName : 'created_at';

        $query = Feedback::query();

        if ($search !== '')
        {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if (in_array($request->input('type'), self::TYPES, true))
        {
            $query->where('type', $request->input('type'));
        }

        if (in_array($request->input('status'), self::STATUSES, true))
        {
            $query->where('status', $request->input('status'));
        }

        $feedbacks = $query
            ->orderBy($columnName, $dir)
            ->orderBy('id', 'desc')
            ->paginate($length);

        return ApiResponse::success($feedbacks);
    }

    public function stats()
    {
        $counts = Feedback::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return ApiResponse::success([
            'total'    => (int)$counts->sum(),
            'pending'  => (int)($counts['pending'] ?? 0),
            'approved' => (int)($counts['approved'] ?? 0),
            'rejected' => (int)($counts['rejected'] ?? 0),
        ]);
    }

    public function jspanel(Request $request)
    {
        $feedback = Feedback::query()->find($request->input('feedback_id'));
        if (!$feedback)
        {
            return ApiResponse::error(
                'بازخورد موردنظر پیدا نشد.',
                null,
                404
            );
        }

        return ApiResponse::success([
            'feedback' => $feedback->makeVisible(['mobile', 'ip_address']),
        ]);
    }

    public function status(Request $request, Feedback $feedback)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', self::STATUSES)],
        ]);

        $feedback->status = $validated['status'];

        // تاریخ تأیید فقط وقتی معنی دارد که وضعیت «تأیید شده» باشد
        if ($validated['status'] === 'approved')
        {
            $feedback->approved_at = $feedback->approved_at ?? now();
        }
        else
        {
            $feedback->approved_at = null;
        }

        $feedback->save();

        $message = match ($validated['status'])
        {
            'approved' => 'بازخورد با موفقیت تأیید شد.',
            'rejected' => 'بازخورد رد شد.',
            default    => 'وضعیت بازخورد تغییر کرد.',
        };

        return ApiResponse::success($feedback->fresh(), $message);
    }

    public function destroy(Feedback $feedback)
    {
        $feedback->delete();

        return ApiResponse::success(null, 'بازخورد با موفقیت حذف شد.');
    }
}