<?php

namespace Tobycroft\AossSdk\V3;

use Tobycroft\AossSdk\Aoss;
use Tobycroft\AossSdk\CaptchaRet;

/**
 * V3 验证码开放接口（AossTGW /v3/captcha/*）PHP 客户端
 *
 * 鉴权采用 V3 凭证信封（见 Envelope），请求头 X-Aoss-Ts / X-Aoss-Kid /
 * X-Aoss-Auth，secret 不明文传输。生成接口返回 JSON，图片位于 data.image
 * （data URI），答案只保存在服务端。
 *
 * 支持类型：text / number / letters / chinese / math / gif / gif_character /
 * dynamic / click / slide。options.config 可传 TuuzCaptcha.Config 全部字段
 * （length/code_set/expire/use_zh/font_size/use_curve/use_noise/dynamic/
 * frames/fps/visibility/use_distort 等），另支持 fast/strips/delay_ms/
 * tolerance/second。
 */
class Captcha extends Aoss
{
    protected string $secret;
    protected string $baseUrl;

    /**
     * @param string $secret 后台签发的 64 位凭证，同时作为信封密钥
     * @param string $baseUrl V3 接口域名根；留空则复用 Aoss::$remote_url
     */
    public function __construct(string $secret, string $baseUrl = '')
    {
        $this->secret = $secret;
        $this->baseUrl = rtrim($baseUrl !== '' ? $baseUrl : $this->remote_url, '/');
    }

    /** 生成验证码；$kind 见类注释 */
    public function create(string $ident, string $kind, array $options = []): CaptchaRet
    {
        $post = self::buildPost($ident, $kind, $options);
        return new CaptchaRet($this->call('/v3/captcha/create', $post));
    }

    /** 字母数字静态验证码；$options['code_type'] 可改字符集 */
    public function text(string $ident, array $options = []): CaptchaRet
    {
        return $this->create($ident, 'text', $options);
    }

    /** 数字静态验证码 */
    public function number(string $ident, array $options = []): CaptchaRet
    {
        $options['code_type'] = 'number';
        return $this->create($ident, 'text', $options);
    }

    /** 纯字母静态验证码 */
    public function letters(string $ident, array $options = []): CaptchaRet
    {
        $options['code_type'] = 'letters';
        return $this->create($ident, 'text', $options);
    }

    /** 中文静态验证码 */
    public function chinese(string $ident, array $options = []): CaptchaRet
    {
        $options['code_type'] = 'chinese';
        return $this->create($ident, 'text', $options);
    }

    /** 算术静态验证码 */
    public function math(string $ident, array $options = []): CaptchaRet
    {
        $options['code_type'] = 'math';
        return $this->create($ident, 'text', $options);
    }

    /** 视觉暂留 GIF 验证码（fast / strips 可调） */
    public function gif(string $ident, array $options = []): CaptchaRet
    {
        return $this->create($ident, 'gif', $options);
    }

    /** 逐帧字符 GIF 验证码（delay_ms 可调） */
    public function gifCharacter(string $ident, array $options = []): CaptchaRet
    {
        return $this->create($ident, 'gif_character', $options);
    }

    /** 心理视觉密码（时间积分）GIF（frames / fps / visibility / use_distort 可调） */
    public function dynamic(string $ident, array $options = []): CaptchaRet
    {
        return $this->create($ident, 'dynamic', $options);
    }

    /** 中文点击验证码（tolerance 可调） */
    public function click(string $ident, array $options = []): CaptchaRet
    {
        return $this->create($ident, 'click', $options);
    }

    /** 滑块验证码（tolerance 可调） */
    public function slide(string $ident, array $options = []): CaptchaRet
    {
        return $this->create($ident, 'slide', $options);
    }

    /**
     * 校验验证码。
     * text/gif/dynamic 传字符串答案；click 传坐标数组；slide 传 x 坐标。
     */
    public function verify(string $ident, string $kind, mixed $answer, array $options = []): CaptchaRet
    {
        $post = self::buildPost($ident, $kind, $options);
        if ($kind === 'click') {
            $post['clicks'] = is_string($answer) ? $answer : json_encode($answer, JSON_UNESCAPED_UNICODE);
        } elseif ($kind === 'slide') {
            $post['x'] = (int)$answer;
        } else {
            $post['code'] = (string)$answer;
        }
        return new CaptchaRet($this->call('/v3/captcha/verify', $post));
    }

    /** 校验文字/GIF 验证码 */
    public function check(string $ident, string $code, array $options = []): CaptchaRet
    {
        return $this->verify($ident, 'text', $code, $options);
    }

    /** 校验文字/GIF 验证码并限制有效期（秒） */
    public function checkInTime(string $ident, string $code, int $second, array $options = []): CaptchaRet
    {
        $options['second'] = $second;
        return $this->verify($ident, 'text', $code, $options);
    }

    /** 校验点击验证码；$clicks 形如 [['x' => 100, 'y' => 80], ...] */
    public function clickCheck(string $ident, array $clicks, array $options = []): CaptchaRet
    {
        return $this->verify($ident, 'click', $clicks, $options);
    }

    /** 校验滑块验证码 */
    public function slideCheck(string $ident, int $x, array $options = []): CaptchaRet
    {
        return $this->verify($ident, 'slide', $x, $options);
    }

    /** 构造表单参数 */
    private static function buildPost(string $ident, string $kind, array $options): array
    {
        $config = $options['config'] ?? [];
        $post = [
            'ident' => $ident,
            'type' => $kind,
            'config' => is_string($config) ? $config : json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
        foreach (['code_type', 'fast', 'strips', 'delay_ms', 'tolerance', 'second'] as $key) {
            if (array_key_exists($key, $options)) {
                $value = $options[$key];
                $post[$key] = is_bool($value) ? ($value ? '1' : '0') : $value;
            }
        }
        return $post;
    }

    /** 发起带 V3 信封的请求，返回原始响应字符串 */
    protected function call(string $path, array $post): string
    {
        $ts = time();
        $headers = [
            'Content-Type: application/x-www-form-urlencoded',
            'X-Aoss-Ts: ' . $ts,
            'X-Aoss-Kid: ' . Envelope::kid($this->secret),
            'X-Aoss-Auth: ' . Envelope::seal($this->secret, $ts),
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->baseUrl . $path);
        self::apply_sni($ch, $this->baseUrl . $path);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);
        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            throw new \RuntimeException('V3 请求失败: ' . $error);
        }
        return $response;
    }
}
