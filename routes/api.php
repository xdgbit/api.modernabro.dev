<?php

use App\Http\Controllers\Api\Public\CaptchaController;
use App\Http\Controllers\Api\Public\FeedbackController;
use App\Http\Controllers\Api\Public\ContactMessageController;
use App\Http\Controllers\Api\Public\FaqController;
use App\Http\Controllers\Api\Public\ServiceController;
use App\Http\Controllers\Api\Public\ServiceRequestController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\Customer\AddressController;
use App\Http\Controllers\Api\Customer\AuthController;
use App\Http\Controllers\Api\Customer\OrderController as CustomerOrderController;

Route::prefix('v1')->group(function () {
    Route::prefix('captcha')
        ->middleware('throttle:30,1')
        ->controller(CaptchaController::class)
        ->group(function () {
            Route::post('/generate', 'generate');
            Route::post('/verify', 'verify');
        });
    Route::get('/faq', [FaqController::class, 'index']);

    Route::group(['prefix' => 'contact'], function () {
        Route::post('/submit', [ContactMessageController::class, 'submit'])
            ->middleware('throttle:5,1');
    });
    // Feedback (انتقادات و پیشنهادات)
    Route::prefix('feedback')->group(function () {
        Route::post('/submit', [FeedbackController::class, 'store'])
            ->middleware('throttle:5,1');

        Route::get('/public', [FeedbackController::class, 'publicList'])
            ->middleware('throttle:60,1');
    });
    // Products
    Route::prefix('product')->group(function () {
        Route::get('/list', [ProductController::class, 'index']);
        Route::get('/show/{slug}', [ProductController::class, 'show']);
    });

    Route::prefix('services')
        ->middleware('throttle:60,1')
        ->group(function () {
            Route::get('/', [ServiceController::class, 'index'])->name('index');

            // مسیرهای ثابت ابتدا
            Route::get('/featured', [ServiceController::class, 'featured'])->name('featured');

            Route::get('/categories', [ServiceController::class, 'categories'])->name('categories');

            Route::post('/request', [ServiceRequestController::class, 'store'])->name('store');

            // مسیر پارامتری در انتها
            Route::get('/{slug}', [ServiceController::class, 'show'])->name('show');
        });

    // Categories
    Route::prefix('categories')->group(function () {
        Route::get('/', [CategoryController::class, 'index']);
        Route::get('/{category:slug}', [CategoryController::class, 'show']);
    });

    // Settings (عمومی)
    Route::prefix('settings')->group(function () {
        Route::get('/public', [SettingController::class, 'public']);
    });

    // ثبت سفارش (بدون نیاز به لاگین، با محدودیت تعداد درخواست)
    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware('throttle:10,1');

    // Customer Authentication
    Route::prefix('customer/auth')->group(function () {

        // Guest
        Route::post('/send-otp', [AuthController::class, 'sendOtp']);
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('/login-password', [AuthController::class, 'loginPassword']);

        // Authenticated
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // Customer Account (نیاز به توکن)
    Route::prefix('customer')
        ->middleware('auth:sanctum')
        ->group(function () {

            // Orders
            Route::get('/orders', [CustomerOrderController::class, 'index']);
            Route::get('/orders/{order}', [CustomerOrderController::class, 'show']);

            // Addresses
            Route::prefix('addresses')->group(function () {
                Route::get('/', [AddressController::class, 'index']);
                Route::post('/', [AddressController::class, 'store']);
                Route::put('/{address}', [AddressController::class, 'update']);
                Route::patch('/{address}/default', [AddressController::class, 'setDefault']);
                Route::delete('/{address}', [AddressController::class, 'destroy']);
            });
        });

    // Admin Settings (نیاز به توکن و دسترسی ادمین)
    Route::prefix('admin/settings')
        ->middleware(['auth:sanctum', 'admin'])
        ->group(function () {
            Route::get('/', [SettingController::class, 'adminShow']);
            Route::post('/', [SettingController::class, 'adminUpdate']);
        });
});