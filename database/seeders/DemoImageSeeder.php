<?php


namespace Database\Seeders;

use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class DemoImageSeeder extends Seeder
{
    private function downloadImage(string $keyword, string $path): ?string
    {
        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        try {
            $response = Http::timeout(30)
                ->retry(2, 1000)
                ->withHeaders([
                    'User-Agent' => 'LaravelDemoStore/1.0 (demo image downloader)',
                ])
                ->get('https://commons.wikimedia.org/w/api.php', [
                    'action' => 'query',
                    'generator' => 'search',
                    'gsrsearch' => $keyword,
                    'gsrnamespace' => 6,
                    'gsrlimit' => 10,
                    'prop' => 'imageinfo',
                    'iiprop' => 'url|mime',
                    'iiurlwidth' => 800,
                    'format' => 'json',
                ]);

            if (!$response->successful()) {
                return null;
            }

            $pages = $response->json('query.pages', []);

            foreach ($pages as $page) {
                $info = $page['imageinfo'][0] ?? [];

                $url = $info['thumburl'] ?? null;

                if (!$url) {
                    continue;
                }

                $image = Http::timeout(30)
                    ->retry(2, 1000)
                    ->get($url);

                if (
                    !$image->successful() ||
                    !str_starts_with(
                        $image->header('Content-Type', ''),
                        'image/'
                    )
                ) {
                    continue;
                }

                Storage::disk('public')->put(
                    $path,
                    $image->body()
                );

                return $path;
            }

        } catch (\Throwable $e) {
            $this->command?->warn($e->getMessage());
        }

        return null;
    }

    public function run(): void
    {
        $categories = [
            'heating-equipment' => 'heating boiler radiator',
            'cooling-equipment' => 'air conditioning system',
            'pumps-water-supply' => 'industrial water pump',
            'pipes-fittings' => 'plumbing pipe fittings',
            'valves-control-equipment' => 'industrial pipe valve',
            'boiler-room-equipment' => 'industrial boiler room',
            'ventilation-equipment' => 'industrial ventilation fan',
            'installation-tools' => 'plumbing tools',
            'heating-packages' => 'wall mounted gas boiler',
            'air-conditioners' => 'air conditioner unit',
        ];

        $products = [
            'heating-packages' => 'wall mounted gas boiler',
            'radiators' => 'panel heating radiator',
            'hot-water-boilers' => 'hot water boiler',
            'burners' => 'industrial gas burner',
            'heaters' => 'industrial gas heater',
            'water-heaters' => 'gas water heater',
            'air-conditioners' => 'split air conditioner',
            'evaporative-coolers' => 'evaporative air cooler',
            'duct-split' => 'ducted air conditioning unit',
            'fan-coils' => 'fan coil unit',
            'chillers' => 'industrial water chiller',
            'mini-chillers' => 'mini chiller',
            'domestic-water-pumps' => 'domestic water pump',
            'industrial-pumps' => 'industrial centrifugal pump',
            'booster-pumps' => 'booster water pump',
            'pressure-tanks' => 'water pressure tank',
            'water-storage-tanks' => 'polyethylene water tank',
            'submersible-pumps' => 'submersible water pump',
            'multilayer-pipes' => 'multilayer plumbing pipe',
            'polypropylene-pipes' => 'polypropylene pipe',
        ];

        $this->command?->info('Downloading category images...');

        foreach ($categories as $slug => $keyword) {
            $path = "images/categories/{$slug}.jpg";

            $saved = $this->downloadImage($keyword, $path);

            if ($saved) {
                ProductCategory::where('slug', $slug)
                    ->update(['image' => $saved]);

                $this->command?->info("Category: {$slug}");
            } else {
                $this->command?->warn("Failed: {$slug}");
            }
        }

        $this->command?->info('Downloading product images...');

        foreach ($products as $slug => $keyword) {
            $category = ProductCategory::where('slug', $slug)->first();

            if (!$category) {
                $this->command?->warn("Category not found: {$slug}");
                continue;
            }

            $product = Product::where('category_id', $category->id)
                ->orderBy('sku')
                ->first();

            if (!$product) {
                $this->command?->warn("Product not found: {$slug}");
                continue;
            }

            $path = "images/products/{$slug}.jpg";

            $saved = $this->downloadImage($keyword, $path);

            if ($saved) {
                $product->update(['image' => $saved]);

                $this->command?->info("Product: {$slug}");
            } else {
                $this->command?->warn("Failed: {$slug}");
            }
        }

        $this->command?->info('Image seeding completed.');
    }
}
