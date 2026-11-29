<?php

namespace Database\Seeders;

use App\Models\Service\Service;
use App\Models\Service\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            'leak-detection' => [
                [
                    'title' => 'تشخیص ترکیدگی و نم‌زدگی',
                    'slug' => 'leak-and-dampness-detection',
                    'short_description' => 'یافتن نشتی پنهان لوله‌ها',
                    'description' => 'تشخیص ترکیدگی لوله‌های مدفون و نم‌زدگی دیوار و کف با تجهیزات صوتی، دوربین اندوسکوپ و دستگاه نشت‌یاب.',
                    'is_featured' => true,
                    'is_active' => true,
                    'sort_order' => 1,
                ],
            ],

            'plumbing' => [
                [
                    'title' => 'لوله‌کشی ساختمان',
                    'slug' => 'building-plumbing',
                    'short_description' => 'اجرای لوله‌کشی آب ساختمان',
                    'description' => 'طراحی و اجرای شبکه لوله‌کشی آب سرد و گرم ساختمان با لوله‌های استاندارد.',
                    'is_featured' => true,
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                [
                    'title' => 'تعویض لوله‌های فرسوده',
                    'slug' => 'old-pipe-replacement',
                    'short_description' => 'تعویض لوله‌های قدیمی و زنگ‌زده',
                    'description' => 'جایگزینی لوله‌های فرسوده و زنگ‌زده با لوله‌های جدید برای جلوگیری از افت فشار و نشتی.',
                    'is_featured' => false,
                    'is_active' => true,
                    'sort_order' => 2,
                ],
            ],

            'water-well' => [
                [
                    'title' => 'حفر چاه آب',
                    'slug' => 'water-well-drilling',
                    'short_description' => 'حفاری چاه آب با دستگاه حفاری',
                    'description' => 'حفاری چاه آب، تست دبی و پمپاژ آزمایشی، و تجهیز چاه با پمپ و لوازم جانبی.',
                    'is_featured' => true,
                    'is_active' => true,
                    'sort_order' => 1,
                ],
            ],

            'heating-systems' => [
                [
                    'title' => 'نصب و تعمیر پکیج و آبگرمکن',
                    'slug' => 'boiler-water-heater-service',
                    'short_description' => 'نصب، سرویس و تعمیر پکیج',
                    'description' => 'نصب، راه‌اندازی، سرویس دوره‌ای و تعمیر پکیج دیواری و آبگرمکن‌های گازی و برقی.',
                    'is_featured' => true,
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                [
                    'title' => 'موتورخانه مرکزی',
                    'slug' => 'central-boiler-room',
                    'short_description' => 'طراحی و نگهداری موتورخانه',
                    'description' => 'طراحی، اجرا و نگهداری موتورخانه مرکزی ساختمان‌ها شامل دیگ، مبدل و تجهیزات کنترلی.',
                    'is_featured' => false,
                    'is_active' => true,
                    'sort_order' => 2,
                ],
            ],

            'pumps-water-treatment' => [
                [
                    'title' => 'نصب و تعمیر پمپ آب',
                    'slug' => 'water-pump-service',
                    'short_description' => 'تأمین و تعمیر پمپ آب',
                    'description' => 'نصب، تعمیر و تعویض پمپ‌های آب خانگی، کارخانه‌ای و پمپ‌های فشارافزا.',
                    'is_featured' => false,
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                [
                    'title' => 'تصفیه آب',
                    'slug' => 'water-treatment',
                    'short_description' => 'تصفیه آب شرب و صنعتی',
                    'description' => 'نصب و راه‌اندازی دستگاه‌های تصفیه آب شامل سختی‌گیر، فیلتر و دستگاه اسمز معکوس.',
                    'is_featured' => true,
                    'is_active' => true,
                    'sort_order' => 2,
                ],
            ],

            'bathroom-fixtures' => [
                [
                    'title' => 'نصب شیرآلات',
                    'slug' => 'fixtures-installation',
                    'short_description' => 'نصب شیرآلات آشپزخانه و حمام',
                    'description' => 'نصب انواع شیرآلات آشپزخانه، حمام و روشویی با رعایت اصول آب‌بندی.',
                    'is_featured' => false,
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                [
                    'title' => 'تعمیر توالت و سیفون',
                    'slug' => 'toilet-and-siphon-repair',
                    'short_description' => 'تعمیر توالت فرنگی و سیفون',
                    'description' => 'رفع گرفتگی، نشتی و تعویض قطعات توالت فرنگی، سیفون و فلاش‌تانک.',
                    'is_featured' => false,
                    'is_active' => true,
                    'sort_order' => 2,
                ],
            ],
        ];

        foreach ($services as $categorySlug => $items) {
            $category = ServiceCategory::where('slug', $categorySlug)->first();

            if (!$category) {
                continue;
            }

            foreach ($items as $item) {
                Service::updateOrCreate(
                    ['slug' => $item['slug']],
                    array_merge($item, [
                        'service_category_id' => $category->id,
                        'image' => null,
                        'meta_title' => $item['title'],
                        'meta_description' => $item['short_description'],
                    ])
                );
            }
        }
    }
}