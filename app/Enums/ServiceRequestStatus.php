<?php

namespace App\Enums;

enum ServiceRequestStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Done = 'done';
    case Cancelled = 'cancelled';

    /**
     * برچسب فارسی برای نمایش در پنل مدیریت
     */
    public function label(): string
    {
        return match ($this) {
            self::New => 'جدید',
            self::Contacted => 'در حال پیگیری',
            self::Done => 'انجام شد',
            self::Cancelled => 'لغو شد',
        };
    }

    /**
     * لیست مقادیر برای استفاده در migration یا validation
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}