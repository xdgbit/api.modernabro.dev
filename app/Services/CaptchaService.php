<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

class CaptchaService
{
    private const TTL_SECONDS = 120;
    private const MAX_ATTEMPTS = 3;

    private function cacheKey(string $token): string
    {
        return 'captcha:' . hash('sha256', $token);
    }

    private function answerHash(string $answer): string
    {
        return hash_hmac(
            'sha256',
            strtoupper(trim($answer)),
            (string)config('app.key')
        );
    }

    public function generate(): array
    {
        // حروف و ارقام مشابه از الفبا حذف شده‌اند تا اشتباه دیداری کمتر شود.
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        $answer = '';
        for ($i = 0; $i < 6; $i++)
        {
            $answer .= $alphabet[ random_int(0, strlen($alphabet) - 1) ];
        }

        $token = Str::random(64);

        Cache::put($this->cacheKey($token), [
            'answer_hash' => $this->answerHash($answer),
            'attempts'    => 0,
            'expires_at'  => now()->addSeconds(self::TTL_SECONDS)->timestamp,
        ], now()->addSeconds(self::TTL_SECONDS));

        return [
            'captcha_token' => $token,
            'svg'           => $this->makeSvg($answer),
            'expires_in'    => self::TTL_SECONDS,
        ];
    }

    public function verify(string $token, string $answer): array
    {
        $key = $this->cacheKey($token);

        // از پردازش هم‌زمان چند درخواست برای یک توکن جلوگیری می‌کند.
        return Cache::lock($key . ':lock', 5)->block(3, function () use ($key, $answer) {
            $record = Cache::get($key);

            if (!$record)
            {
                return [
                    'success'            => false,
                    'message'            => 'کپچا منقضی شده یا معتبر نیست. کپچای جدید دریافت کنید.',
                    'attempts_remaining' => 0,
                    'expired'            => true,
                ];
            }

            if (hash_equals($record['answer_hash'], $this->answerHash($answer)))
            {
                Cache::forget($key);

                return [
                    'success'            => true,
                    'message'            => 'کپچا با موفقیت تأیید شد.',
                    'attempts_remaining' => self::MAX_ATTEMPTS - $record['attempts'],
                ];
            }

            $record['attempts']++;
            $remaining = self::MAX_ATTEMPTS - $record['attempts'];

            if ($remaining <= 0)
            {
                Cache::forget($key);

                return [
                    'success'            => false,
                    'message'            => 'تعداد تلاش‌های مجاز تمام شد. کپچای جدید دریافت کنید.',
                    'attempts_remaining' => 0,
                    'expired'            => true,
                ];
            }

            // TTL قبلی حفظ می‌شود؛ هر پاسخ اشتباه زمان کپچا را تمدید نمی‌کند.
            Cache::put(
                $key,
                $record,
                now()->addSeconds(self::TTL_SECONDS)
            );

            return [
                'success'            => false,
                'message'            => 'کد واردشده صحیح نیست.',
                'attempts_remaining' => $remaining,
                'expired'            => false,
            ];
        });
    }

    private function makeSvg(string $answer): string
    {
        $width = 190;
        $height = 65;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg"'
            . ' width="' . $width . '" height="' . $height . '"'
            . ' viewBox="0 0 ' . $width . ' ' . $height . '">';

        $svg .= '<rect width="100%" height="100%" fill="#f3f4f6"/>';

        // خطوط مزاحم
        for ($i = 0; $i < 5; $i++)
        {
            $x1 = random_int(0, $width);
            $y1 = random_int(0, $height);
            $x2 = random_int(0, $width);
            $y2 = random_int(0, $height);
            $color = sprintf('#%06X', random_int(0x777777, 0xBBBBBB));

            $svg .= '<line x1="' . $x1 . '" y1="' . $y1
                . '" x2="' . $x2 . '" y2="' . $y2
                . '" stroke="' . $color . '" stroke-width="1.5"/>';
        }

        // نقاط نویز
        for ($i = 0; $i < 35; $i++)
        {
            $x = random_int(0, $width);
            $y = random_int(0, $height);
            $svg .= '<circle cx="' . $x . '" cy="' . $y
                . '" r="' . random_int(1, 2)
                . '" fill="#9ca3af"/>';
        }

        // حروف و ارقام با چرخش تصادفی
        for ($i = 0; $i < strlen($answer); $i++)
        {
            $x = 20 + ($i * 29);
            $y = random_int(39, 49);
            $rotation = random_int(-18, 18);
            $color = sprintf('#%06X', random_int(0x111111, 0x555555));

            $svg .= '<text x="' . $x . '" y="' . $y
                . '" font-family="Arial, sans-serif" font-size="27"'
                . ' font-weight="bold" fill="' . $color . '"'
                . ' transform="rotate(' . $rotation . ' ' . $x . ' ' . $y . ')">'
                . $answer[ $i ]
                . '</text>';
        }

        $svg .= '</svg>';

        return $svg;
    }
}
