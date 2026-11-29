<?php

namespace Database\Seeders;

use App\Models\Service\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'title' => 'تشخیص نشتی و نم‌زدگی',
                'slug' => 'leak-detection',
                'short_description' => 'یافتن دقیق نشتی و ترکیدگی لوله‌ها',
                'description' => 'تشخیص ترکیدگی و نشتی لوله‌های مدفون و توکار با تجهیزات صوتی و دوربین اندوسکوپ، بدون تخریب غیرضروری.',
                'image' => null,
                'icon' => 'Droplets',
                'sort_order' => 1,
                'is_active' => true,
                'meta_title' => 'تشخیص نشتی و نم‌زدگی',
                'meta_description' => 'تشخیص سریع و دقیق نشتی آب و نم‌زدگی ساختمان',
            ],
            [
                'title' => 'لوله‌کشی و تأسیسات آب',
                'slug' => 'plumbing',
                'short_description' => 'لوله‌کشی آب سرد و گرم ساختمان',
                'description' => 'اجرای لوله‌کشی آب سرد و گرم ساختمان‌های مسکونی، تجاری و صنعتی مطابق با استانداردها.',
                'image' => null,
                'icon' => 'Wrench',
                'sort_order' => 2,
                'is_active' => true,
                'meta_title' => 'خدمات لوله‌کشی ساختمان',
                'meta_description' => 'اجرا و تعویض لوله‌کشی آب ساختمان',
            ],
            [
                'title' => 'حفر چاه آب',
                'slug' => 'water-well',
                'short_description' => 'حفاری و تجهیز چاه آب',
                'description' => 'حفر چاه آب با دستگاه‌های حفاری، تست دبی و تجهیز چاه با پمپ و لوازم جانبی.',
                'image' => null,
                'icon' => 'Drill',
                'sort_order' => 3,
                'is_active' => true,
                'meta_title' => 'خدمات حفر چاه آب',
                'meta_description' => 'حفاری، تست دبی و تجهیز چاه آب',
            ],
            [
                'title' => 'تأسیسات گرمایشی',
                'slug' => 'heating-systems',
                'short_description' => 'پکیج، آبگرمکن و موتورخانه',
                'description' => 'نصب، راه‌اندازی، سرویس و تعمیر پکیج، آبگرمکن و موتورخانه‌های مرکزی.',
                'image' => null,
                'icon' => 'Flame',
                'sort_order' => 4,
                'is_active' => true,
                'meta_title' => 'خدمات تأسیسات گرمایشی',
                'meta_description' => 'نصب و تعمیر پکیج، آبگرمکن و موتورخانه',
            ],
            [
                'title' => 'پمپ و تصفیه آب',
                'slug' => 'pumps-water-treatment',
                'short_description' => 'پمپ‌های آب و سیستم‌های تصفیه',
                'description' => 'تأمین، نصب و تعمیر پمپ‌های آب و راهکارهای تصفیه آب شرب و صنعتی.',
                'image' => null,
                'icon' => 'Filter',
                'sort_order' => 5,
                'is_active' => true,
                'meta_title' => 'خدمات پمپ و تصفیه آب',
                'meta_description' => 'نصب و تعمیر پمپ آب و دستگاه‌های تصفیه آب',
            ],
            [
                'title' => 'شیرآلات و تجهیزات بهداشتی',
                'slug' => 'bathroom-fixtures',
                'short_description' => 'نصب و تعمیر شیرآلات و سرویس بهداشتی',
                'description' => 'نصب، تعمیر و تعویض شیرآلات، توالت، سیفون و سایر تجهیزات بهداشتی.',
                'image' => null,
                'icon' => 'ShowerHead',
                'sort_order' => 6,
                'is_active' => true,
                'meta_title' => 'خدمات شیرآلات و بهداشتی',
                'meta_description' => 'نصب و تعمیر شیرآلات، توالت و سرویس بهداشتی',
            ],
        ];

        foreach ($categories as $category) {
            ServiceCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}