<?php

namespace App\Http\Helpers\Classes\SmsAPI\Melipayamak;

class Melipayamak_SendSMS extends Melipayamak
{
    /**
     * Gets API Send SMS URL.
     */
    protected function getAPISendSMSUrl()
    {
        return 'SendSMS/SendSMS';
    }

    /**
     * Send SMS.
     *
     * @param string|array $to
     * @param string $from
     * @param string $text
     * @return mixed
     */
    public function sendSMS($to, $from, $text)
    {
        $url = $this->API_URL . $this->getAPISendSMSUrl();

        $data = [
            'username' => $this->Username,
            'password' => $this->Password,
            'to'       => is_array($to) ? implode(',', $to) : $to,
            'from'     => $from,
            'text'     => $text,
        ];

        $response = $this->_execute($url, $data);

        return json_decode($response);
    }

    public function sendPatternSMS($to, $bodyId, array $parameters)
    {
        $url = $this->API_URL . 'SendSMS/BaseServiceNumber';

        $data = [
            'username' => $this->Username,
            'password' => $this->Password,
            'text'     => implode(';', array_values($parameters)),
            'to'       => $to,
            'bodyId'   => $bodyId,
        ];

        $response = $this->_execute($url, $data);

        return json_decode($response);
    }
}
