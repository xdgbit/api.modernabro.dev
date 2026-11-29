<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class SiteSetting extends Model
{
    public const CACHE_KEY = 'site_settings.public';

    protected $fillable = [
        'brand_name',
        'brand_subtitle',
        'logo_path',
        'footer_description',
        'trust_text',
        'copyright_text',
        'about_text',
        'working_hours',
        'contact_phone',
        'contact_email',
        'contact_address',
        'contact_map_url',
        'socials',
    ];

    protected $casts = [
        'socials' => 'array',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
    }

    // همیشه یک ردیف برمی‌گرداند
    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1], ['brand_name' => '']);
    }

    // شکل خروجی API عمومی (با همان ساختاری که mapSiteSettings انتظار دارد)
    public function toPublicArray(): array
    {
        return [
            'brand_name'         => $this->brand_name ?? '',
            'brand_subtitle'     => $this->brand_subtitle ?? '',
            'logo_url'           => $this->logo_path ? Storage::disk('public')->url($this->logo_path) : '',
            'footer_description' => $this->footer_description ?? '',
            'trust_text'         => $this->trust_text ?? '',
            'copyright_text'     => $this->copyright_text ?? '',
            'about_text'         => $this->about_text ?? '',
            'working_hours'      => $this->working_hours ?? '',
            'contact' => [
                'phone'     => $this->contact_phone ?? '',
                'email'     => $this->contact_email ?? '',
                'address'   => $this->contact_address ?? '',
                'map_url'   => $this->contact_map_url ?? '',
            ],
            'socials' => collect($this->socials ?? [])
                ->filter(fn ($i) => !empty($i['url']))
                ->map(fn ($i) => [
                    'title' => (string) ($i['title'] ?? ''),
                    'url'   => (string) $i['url'],
                ])
                ->values()
                ->all(),
        ];
    }
}