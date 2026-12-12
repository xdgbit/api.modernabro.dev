<?php


namespace App\Http\Helpers\Classes\SmsAPI\Melipayamak;

use App\Models\SmsProvider;

class Melipayamak
{
    public string $API_URL;
    public string $Username;
    public string $Password;

    public function __construct($Username = null, $Password = null)
    {
        $provider = SmsProvider::where('provider', 'melipayamak')->first();

        $this->API_URL = $provider?->api_url
            ?: config('sms_panels.melipayamak.api_url')
                ?: 'https://rest.payamak-panel.com/api/';

        $this->Username = $Username
            ?: $provider?->username
                ?: config('sms_panels.melipayamak.username');

        $this->Password = $Password
            ?: $provider?->password
                ?: config('sms_panels.melipayamak.password');

        $this->API_URL = rtrim($this->API_URL, '/') . '/';

        if (!$this->Username || !$this->Password) {
            throw new \RuntimeException(
                'تنظیمات اتصال به ملی پیامک ناقص است.'
            );
        }
    }

    /**
     * Executes API request.
     */
    public function _execute(
        string $url,
               $postData = false,
               $method = 'POST'
    ) {
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded',
            ],
        ]);

        if ($postData !== false) {
            curl_setopt(
                $curl,
                CURLOPT_POSTFIELDS,
                http_build_query($postData)
            );
        }

        $response = curl_exec($curl);

        if ($response === false) {
            $error = curl_error($curl);
            curl_close($curl);

            throw new \RuntimeException(
                'خطا در ارتباط با ملی پیامک: ' . $error
            );
        }

        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new \RuntimeException(
                "خطای HTTP در ارتباط با ملی پیامک: {$httpCode}"
            );
        }

        return $response;
    }
}
