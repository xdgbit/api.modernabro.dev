<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $services = [

            // تأسیسات آب ساختمان
            'building-water-facilities' => [
                ['تشخیص ترکیدگی و نم‌زدگی', 'leak-detection', 1],
                ['لوله‌کشی آب سرد و گرم', 'cold-hot-water-piping', 2],
                ['لوله‌کشی شوفاژ', 'heating-piping', 3],
                ['تهویه و تبرید', 'ventilation-refrigeration', 4],
                ['موتورخانه مرکزی', 'central-engine-room', 5],
                ['نصب و تعمیر پکیج دیواری و زمینی', 'wall-floor-package', 6],
                ['پمپ‌های تحت فشار ساختمانی', 'building-pressure-pumps', 7],
                ['تصفیه آب خانگی', 'home-water-purification', 8],
                ['نصب و تعمیر کولر گازی و آبی', 'air-conditioner', 9],
                ['نصب تجهیزات سرویس بهداشتی', 'bathroom-equipment', 10],
                ['استخر، سونا و جکوزی', 'pool-sauna-jacuzzi', 11],
                ['سیستم اعلام و اطفاء حریق', 'fire-alarm-extinguishing', 12],
                ['مخازن ذخیره آب و استخر', 'water-storage-tanks-pools', 13],
                ['عایق‌کاری با تکنولوژی نانو', 'nano-insulation', 14],
            ],

            // تأسیسات آب کشاورزی
            'agricultural-water-facilities' => [
                ['طراحی و اجرای آبیاری قطره‌ای', 'drip-irrigation', 1],
                ['طراحی و اجرای آبیاری بارانی', 'sprinkler-irrigation', 2],
                ['حفر چاه عمیق و نیمه‌عمیق', 'deep-semi-deep-well-drilling', 3],
                ['لایروبی و احیای چاه', 'well-cleaning-restoration', 4],
                ['جدارگذاری و فرچه‌زنی چاه', 'well-casing-brushing', 5],
                ['نصب و تعویض پمپ چاه', 'well-pump-installation', 6],
                ['انتقال خطوط آب و لوله‌کشی', 'water-transfer-pipelines', 7],
                ['سیستم گرمایش گلخانه', 'greenhouse-heating', 8],
                ['ایستگاه پمپاژ و موتورخانه', 'pumping-station', 9],
                ['تصفیه‌خانه و سیستم کودزنی', 'water-treatment-fertilizer', 10],
                ['پمپ‌های تحت فشار آبیاری', 'irrigation-pressure-pumps', 11],
            ],

            // پیمانکاری و معماری
            'construction-contracting-architecture' => [
                ['سرپرستی و نظارت ساختمان', 'building-supervision', 1],
                ['نقشه‌برداری و تفکیک زمین', 'land-surveying', 2],
                ['تخریب، خاک‌برداری و گودبرداری', 'demolition-excavation', 3],
                ['مهار و حفاظت ساختمان‌های مجاور', 'adjacent-building-protection', 4],
                ['اجرای فونداسیون و شناژ', 'foundation-construction', 5],
                ['آرماتوربندی و بتن‌ریزی', 'reinforcement-concrete', 6],
                ['اجرای اسکلت فلزی و بتنی', 'steel-concrete-structure', 7],
                ['سفت‌کاری ساختمان', 'building-rough-work', 8],
                ['حمل مصالح و بالابر ساختمانی', 'construction-material-lifting', 9],
                ['تأسیسات برق ساختمان', 'building-electrical-installation', 10],
                ['نصب و اجرای آسانسور', 'elevator-installation', 11],
                ['درب و پنجره دوجداره', 'double-glazed-doors-windows', 12],
                ['سنگ‌کاری نما و پله', 'building-stonework', 13],
                ['گازکشی ساختمان', 'building-gas-piping', 14],
                ['تأسیسات مکانیکی و آب ساختمان', 'mechanical-water-installation', 15],
                ['گچ‌کاری ساختمان', 'plastering', 16],
                ['نقاشی و کاغذدیواری', 'painting-wallpaper', 17],
                ['اعلام و اطفاء حریق', 'fire-protection', 18],
                ['دوربین مداربسته و دزدگیر', 'cctv-alarm-security', 19],
                ['تهویه و تبرید', 'building-ventilation', 20],
                ['سیستم‌های گرمایشی و سرمایشی', 'heating-cooling-systems', 21],
                ['کاشی و سرامیک', 'tile-ceramic-installation', 22],
            ],

            // اتفاقات آب مشهد
            'water-emergency-mashhad' => [
                ['رفع حوادث و اتفاقات آب ساختمان', 'building-water-emergency', 1],
                ['رفع نشتی و ترکیدگی لوله', 'pipe-leak-repair', 2],
                ['تعمیرات اضطراری لوله‌کشی آب', 'emergency-water-pipe-repair', 3],
            ],

            // تشخیص ترکیدگی و نم‌زدگی مشهد
            'leak-detection-mashhad' => [
                ['تشخیص ترکیدگی با دستگاه دیجیتال', 'digital-leak-detection', 1],
                ['تشخیص نشتی با دوربین آندوسکوپی', 'endoscopic-leak-detection', 2],
                ['تشخیص نم‌زدگی و رطوبت', 'moisture-detection', 3],
                ['تعمیرات بدون تخریب', 'non-destructive-repair', 4],
                ['تعمیرات با تخریب', 'destructive-repair', 5],
                ['عایق‌کاری و تعمیرات با تکنولوژی نانو', 'nano-waterproofing-repair', 6],
            ],
        ];

        foreach ($services as $categorySlug => $items) {

            $categoryId = DB::table('service_categories')
                ->where('slug', $categorySlug)
                ->value('id');

            if (!$categoryId) {
                throw new \RuntimeException(
                    "Service category not found: {$categorySlug}"
                );
            }

            foreach ($items as [$title, $slug, $sortOrder]) {

                DB::table('services')->updateOrInsert(
                    ['slug' => $slug],
                    [
                        'service_category_id' => $categoryId,
                        'title' => $title,
                        'short_description' => $title . ' با تجهیزات تخصصی و نیروی مجرب',
                        'is_featured' => false,
                        'is_active' => true,
                        'sort_order' => $sortOrder,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }
        }
    }
}
