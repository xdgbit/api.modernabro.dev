<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class FeedbackSeeder extends Seeder
{
    public function run(): void
    {
        $feedbacks = [
            [
                'type' => 'critique',
                'name' => 'علی رضایی',
                'mobile' => '09123456789',
                'anonymous' => false,
                'message' => 'فرآیند ثبت‌نام کمی پیچیده است. لطفاً آن را ساده‌تر کنید.',
                'status' => 'approved',
            ],
            [
                'type' => 'suggestion',
                'name' => 'محمد احمدی',
                'mobile' => '09123456788',
                'anonymous' => false,
                'message' => 'پیشنهاد می‌کنم امکان استفاده از حالت تاریک به سایت اضافه شود.',
                'status' => 'pending',
            ],
            [
                'type' => 'report',
                'name' => null,
                'mobile' => '09123456787',
                'anonymous' => true,
                'message' => 'در صفحه پرداخت با خطای غیرمنتظره مواجه شدم.',
                'status' => 'pending',
            ],
            [
                'type' => 'suggestion',
                'name' => 'رضا محمدی',
                'mobile' => '09123456786',
                'anonymous' => false,
                'message' => 'اضافه شدن امکان جستجوی پیشرفته می‌تواند مفید باشد.',
                'status' => 'rejected',
            ],
            [
                'type' => 'critique',
                'name' => null,
                'mobile' => '09123456785',
                'anonymous' => true,
                'message' => 'سرعت بارگذاری صفحات در موبایل پایین است.',
                'status' => 'approved',
            ],
        ];

        foreach ($feedbacks as $feedback) {
            DB::table('feedbacks')->insert([
                ...$feedback,
                'ip_address' => fake()->ipv4(),
                'approved_at' => $feedback['status'] === 'approved'
                    ? Carbon::now()
                    : null,
                'created_at' => now(),
                'updated_at' => now(),
                'deleted_at' => null,
            ]);
        }
    }
}