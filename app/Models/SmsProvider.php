<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsProvider extends Model
{
    protected $fillable = [
        'provider',
        'title',
        'api_url',
        'api_key',
        'secret_key',
        'username',
        'password',
        'sender_number',
        'is_active',
    ];

    protected $hidden = [
        'api_key',
        'secret_key',
        'password',
    ];

    protected function casts(): array
    {
        return [
            'api_key'    => 'encrypted',
            'secret_key' => 'encrypted',
            'password'   => 'encrypted',
            'is_active'  => 'boolean',
        ];
    }

    public static function initializeProviders(): void
    {
        $providers = [
            'sms_ir'      => 'SMS.ir',
            'melipayamak' => 'ملی پیامک',
        ];

        foreach ($providers as $key => $title)
        {
            static::firstOrCreate(
                ['provider' => $key],
                ['title' => $title]
            );
        }
    }
}