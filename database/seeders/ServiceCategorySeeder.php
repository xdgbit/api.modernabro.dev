<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $categories = [
            [
                'title' => 'تأسیسات مشهد',
                'slug' => 'tasisat-mashhad',
                'short_description' => 'ارائه خدمات تخصصی تأسیسات ساختمانی، کشاورزی و پیمانکاری در مشهد',
                'sort_order' => 1,
                'children' => [
                    [
                        'title' => 'تأسیسات آب ساختمان',
                        'slug' => 'building-water-facilities',
                        'short_description' => 'طراحی، اجرا، نصب، راه‌اندازی و تعمیرات تأسیسات آب ساختمان',
                        'sort_order' => 1,
                    ],
                    [
                        'title' => 'تأسیسات آب کشاورزی، گلخانه و فضای سبز',
                        'slug' => 'agricultural-water-facilities',
                        'short_description' => 'طراحی، اجرا، تعمیرات و راه‌اندازی تأسیسات آبیاری کشاورزی و گلخانه',
                        'sort_order' => 2,
                    ],
                    [
                        'title' => 'پیمانکاری و معماری ساختمان',
                        'slug' => 'construction-contracting-architecture',
                        'short_description' => 'خدمات پیمانکاری، معماری، نظارت و اجرای پروژه‌های ساختمانی',
                        'sort_order' => 3,
                    ],
                ],
            ],
            [
                'title' => 'اتفاقات آب مشهد',
                'slug' => 'water-emergency-mashhad',
                'short_description' => 'رسیدگی به حوادث، نشتی‌ها و مشکلات تأسیسات آب ساختمان',
                'sort_order' => 2,
                'children' => [],
            ],
            [
                'title' => 'تشخیص ترکیدگی و نم‌زدگی مشهد',
                'slug' => 'leak-detection-mashhad',
                'short_description' => 'تشخیص تخصصی ترکیدگی لوله و نم‌زدگی با دستگاه دیجیتال و دوربین آندوسکوپی',
                'sort_order' => 3,
                'children' => [],
            ],
        ];

        foreach ($categories as $category) {
            $children = $category['children'];

            unset($category['children']);

            $parentId = DB::table('service_categories')
                ->where('slug', $category['slug'])
                ->value('id');

            if ($parentId) {
                DB::table('service_categories')
                    ->where('id', $parentId)
                    ->update(array_merge($category, [
                        'updated_at' => $now,
                    ]));
            } else {
                $parentId = DB::table('service_categories')->insertGetId(
                    array_merge($category, [
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])
                );
            }

            foreach ($children as $child) {
                DB::table('service_categories')->updateOrInsert(
                    ['slug' => $child['slug']],
                    array_merge($child, [
                        'parent_id' => $parentId,
                        'is_active' => true,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ])
                );
            }
        }
    }
}
