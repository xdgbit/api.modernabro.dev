<?php

namespace Database\Seeders;

use App\Models\Product\ProductCategory;
use Illuminate\Database\Seeder;

class ProductCategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'تجهیزات گرمایشی' => [
                'slug' => 'heating-equipment',
                'children' => [
                    ['title' => 'پکیج گرمایشی', 'slug' => 'heating-packages'],
                    ['title' => 'رادیاتور', 'slug' => 'radiators'],
                    ['title' => 'دیگ آب گرم', 'slug' => 'hot-water-boilers'],
                    ['title' => 'مشعل', 'slug' => 'burners'],
                    ['title' => 'هیتر و بخاری صنعتی', 'slug' => 'heaters'],
                    ['title' => 'آبگرمکن', 'slug' => 'water-heaters'],
                ],
            ],

            'تجهیزات سرمایشی' => [
                'slug' => 'cooling-equipment',
                'children' => [
                    ['title' => 'کولر گازی', 'slug' => 'air-conditioners'],
                    ['title' => 'کولر آبی', 'slug' => 'evaporative-coolers'],
                    ['title' => 'داکت اسپلیت', 'slug' => 'duct-split'],
                    ['title' => 'فن کویل', 'slug' => 'fan-coils'],
                    ['title' => 'چیلر', 'slug' => 'chillers'],
                    ['title' => 'مینی چیلر', 'slug' => 'mini-chillers'],
                ],
            ],

            'پمپ و تجهیزات آبرسانی' => [
                'slug' => 'pumps-water-supply',
                'children' => [
                    ['title' => 'پمپ آب خانگی', 'slug' => 'domestic-water-pumps'],
                    ['title' => 'پمپ صنعتی', 'slug' => 'industrial-pumps'],
                    ['title' => 'بوستر پمپ', 'slug' => 'booster-pumps'],
                    ['title' => 'منبع تحت فشار', 'slug' => 'pressure-tanks'],
                    ['title' => 'منبع ذخیره آب', 'slug' => 'water-storage-tanks'],
                    ['title' => 'پمپ کفکش و لجن‌کش', 'slug' => 'submersible-pumps'],
                ],
            ],

            'لوله و اتصالات' => [
                'slug' => 'pipes-fittings',
                'children' => [
                    ['title' => 'لوله پنج‌لایه', 'slug' => 'multilayer-pipes'],
                    ['title' => 'لوله پلی‌پروپیلن', 'slug' => 'polypropylene-pipes'],
                    ['title' => 'لوله PVC و UPVC', 'slug' => 'pvc-pipes'],
                    ['title' => 'لوله فلزی', 'slug' => 'metal-pipes'],
                    ['title' => 'اتصالات لوله', 'slug' => 'pipe-fittings'],
                    ['title' => 'اتصالات برنجی', 'slug' => 'brass-fittings'],
                ],
            ],

            'شیرآلات و تجهیزات کنترلی' => [
                'slug' => 'valves-control-equipment',
                'children' => [
                    ['title' => 'شیر فلکه', 'slug' => 'gate-valves'],
                    ['title' => 'شیر یک‌طرفه', 'slug' => 'check-valves'],
                    ['title' => 'شیر برقی', 'slug' => 'solenoid-valves'],
                    ['title' => 'شیر فشارشکن', 'slug' => 'pressure-reducing-valves'],
                    ['title' => 'ترموستات', 'slug' => 'thermostats'],
                    ['title' => 'مانومتر و گیج فشار', 'slug' => 'pressure-gauges'],
                ],
            ],

            'تجهیزات موتورخانه' => [
                'slug' => 'boiler-room-equipment',
                'children' => [
                    ['title' => 'منبع کویل‌دار', 'slug' => 'coil-tanks'],
                    ['title' => 'منبع دوجداره', 'slug' => 'double-wall-tanks'],
                    ['title' => 'کلکتور', 'slug' => 'collectors'],
                    ['title' => 'سختی‌گیر آب', 'slug' => 'water-softeners'],
                    ['title' => 'مبدل حرارتی', 'slug' => 'heat-exchangers'],
                    ['title' => 'تجهیزات جانبی موتورخانه', 'slug' => 'boiler-room-accessories'],
                ],
            ],

            'تجهیزات تهویه و هواکش' => [
                'slug' => 'ventilation-equipment',
                'children' => [
                    ['title' => 'هواکش', 'slug' => 'exhaust-fans'],
                    ['title' => 'فن صنعتی', 'slug' => 'industrial-fans'],
                    ['title' => 'کانال هوا', 'slug' => 'air-ducts'],
                    ['title' => 'دریچه هوا', 'slug' => 'air-grilles'],
                    ['title' => 'فیلتر هوا', 'slug' => 'air-filters'],
                ],
            ],

            'ابزار و لوازم نصب' => [
                'slug' => 'installation-tools',
                'children' => [
                    ['title' => 'ابزار لوله‌کشی', 'slug' => 'plumbing-tools'],
                    ['title' => 'عایق لوله و حرارتی', 'slug' => 'pipe-insulation'],
                    ['title' => 'نوار تفلون و آب‌بندی', 'slug' => 'sealing-materials'],
                    ['title' => 'بست و ساپورت', 'slug' => 'pipe-clamps-supports'],
                    ['title' => 'لوازم جانبی نصب', 'slug' => 'installation-accessories'],
                ],
            ],
        ];

        foreach ($tree as $parentTitle => $parentData) {
            $parent = ProductCategory::updateOrCreate(
                ['slug' => $parentData['slug']],
                [
                    'parent_id' => null,
                    'title' => $parentTitle,
                    'description' => 'دسته‌بندی اصلی ' . $parentTitle,
                    'image' => null,
                    'sort_order' => 0,
                ]
            );

            foreach ($parentData['children'] as $index => $child) {
                ProductCategory::updateOrCreate(
                    ['slug' => $child['slug']],
                    [
                        'parent_id' => $parent->id,
                        'title' => $child['title'],
                        'description' => 'زیرمجموعه ' . $parentTitle,
                        'image' => null,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }
}
