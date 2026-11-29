<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    public function datatable(Request $request)
    {
        $search = trim((string)$request->input('search', ''));
        $dir = $request->input('dir') === 'desc' ? 'desc' : 'asc';
        $length = max(1, min(100, (int)$request->input('length', 10)));
        $columnName = $request->input('column_name', 'sort_order');

        $allowedColumns = ['id', 'question', 'sort_order', 'is_active', 'created_at'];
        $columnName = in_array($columnName, $allowedColumns, true) ? $columnName : 'sort_order';

        $query = Faq::query();

        if ($search !== '')
        {
            $query->where(function ($query) use ($search) {
                $query->where('question', 'like', "%{$search}%")
                    ->orWhere('answer', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status'))
        {
            $status = $request->input('status');

            if (in_array($status, ['active', 'inactive'], true))
            {
                $query->where('is_active', $status === 'active');
            }
        }

        $faqs = $query
            ->orderBy($columnName, $dir)
            ->orderBy('id', 'asc')
            ->paginate($length);

        return ApiResponse::success($faqs);
    }

    public function jspanel(Request $request)
    {
        $faqId = $request->input('faq_id');
        $faq = null;

        if ($faqId)
        {
            $faq = Faq::query()->find($faqId);

            if (!$faq)
            {
                return ApiResponse::error(
                    'سوال موردنظر پیدا نشد.',
                    null,
                    404
                );
            }
        }

        return ApiResponse::success([
            'faq' => $faq,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateFaq($request);

        $faq = Faq::create($validated);

        return ApiResponse::success($faq, 'سوال با موفقیت ثبت شد.');
    }

    public function update(Request $request, Faq $faq)
    {
        $validated = $this->validateFaq($request);

        $faq->update($validated);

        return ApiResponse::success($faq->fresh(), 'سوال با موفقیت ویرایش شد.');
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();

        return ApiResponse::success(null, 'سوال با موفقیت حذف شد.');
    }

    private function validateFaq(Request $request): array
    {
        $validated = $request->validate([
            'question'   => ['required', 'string', 'max:500'],
            'answer'     => ['required', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active'  => ['required', 'boolean'],
        ]);

        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        return $validated;
    }
}