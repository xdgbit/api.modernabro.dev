<?php

namespace App\Http\Controllers\Api\Public;

use Illuminate\Http\Request;
use App\Services\CaptchaService;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class CaptchaController extends Controller
{
    public function __construct(
        private readonly CaptchaService $captchaService
    ) {}

    public function generate(): JsonResponse
    {
        return response()
            ->json($this->captchaService->generate())
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function verify(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'captcha_token' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'min:1', 'max:10'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'اطلاعات ارسالی معتبر نیست.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->captchaService->verify(
            $request->string('captcha_token')->toString(),
            $request->string('code')->toString()
        );

        return response()
            ->json($result, 200)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
