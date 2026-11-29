<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::updateOrCreate(['id' => 1], [
            'brand_name'         => 'مدرن آبرو',
            'brand_subtitle'     => 'مرجع تخصصی تجهیزات تأسیساتی',
            'footer_description' => 'خرید مطمئن و آسان لوله و اتصالات، شیرآلات، پمپ و سیستم‌های گرمایشی و سرمایشی.',
            'trust_text'         => 'ضمانت اصالت کالا',
            'copyright_text'     => 'تمامی حقوق این وب‌سایت متعلق به مدرن آبرو است.',
            'working_hours'      => 'شنبه تا پنج‌شنبه، ۹ تا ۱۸',
            'contact_phone'      => '۰۲۱-۱۲۳۴۵۶۷۸',
            'contact_email'      => 'info@example.com',
            'contact_address'    => 'آدرس فروشگاه',
            'socials'            => [
                ['title' => 'Instagram', 'url' => 'https://instagram.com/your_page'],
            ],
        ]);
    }
}