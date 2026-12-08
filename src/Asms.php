<?php

namespace Tobycroft\AossSdk;


class Asms extends Aoss
{
    protected string $remote_url = 'https://upload.familyeducation.org.cn:433';
    protected string $send_path = '/v1/sms/single/push';
    protected string $send_url;
    protected string $name;

    public function __construct($name, $token)
    {
        $this->name = $name;
        $this->token = $token;

        if (empty($remote_url)) {
            $this->send_url = $this->remote_url;
            $this->send_url .= $this->send_path;
        }
    }


    /**
     * @param $real_path
     * @param $mime_type
     * @param $file_name
     * @return AossSimpleRet|AossCompleteRet
     */
    public function sms_send($phone, $quhao, $text, $ip): AsmsCompleteRet
    {
        $ts = time();
        $phone = trim((string)$phone);
        $text = trim((string)$text);
        $quhao = trim((string)$quhao);
        if ($quhao === '') {
            $quhao = '86';
        }
        // v2 signature must match AossTGW: HMAC-SHA256 over length-prefixed
        // fields, with the project's `code` as key.
        $fields = [$this->name, (string)$ts, $phone, $quhao, $text];
        $canonical = 'v2';
        foreach ($fields as $field) {
            $canonical .= '|' . strlen($field) . ':' . $field;
        }
        $sign = hash_hmac('sha256', $canonical, $this->token);
        $post = [
            'phone' => $phone,
            'quhao' => $quhao,
            'text' => $text,
            'ip' => $ip,
            'ts' => $ts,
            'name' => $this->name,
            'sign' => $sign,
        ];

        $ret = self::raw_post($this, $this->send_url, $post);
        return new AsmsCompleteRet($ret);
    }

    public static function raw_post($send_url, $postData): bool|string
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $send_url);
        self::apply_sni($ch, $send_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        $response = curl_exec($ch);
        return $response;
    }


}