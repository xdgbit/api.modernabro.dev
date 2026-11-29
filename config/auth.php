<?php

use App\Models\User;

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'sanctum'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'user_customers'),
    ],

    'guards' => [

        // مشتری‌ها: Bearer Token با Sanctum
        'sanctum' => [
            'driver' => 'sanctum',
            'provider' => 'user_customers',
        ],

        'user_expert' => [
            'driver' => 'session',
            'provider' => 'user_experts',
        ],

    ],

    'providers' => [

        'user_customers' => [
            'driver' => 'eloquent',
            'model' => User\Customer\UserCustomer::class,
        ],

        'user_experts' => [
            'driver' => 'eloquent',
            'model' => User\UserExpert::class,
        ],

    ],

    'passwords' => [
        'user_customers' => [
            'provider' => 'user_customers',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];