<?php

namespace Tobycroft\AossSdk\V3;

/**
 * V3 临时取件码本地算法（与 AossTGW app/v3/file/delivery.go 严格对齐）
 *
 *   sign = md5(end . '|' . md5 . '|' . secret)
 *   code = base64url(end . '|' . md5 . '|' . sign)
 *   url  = {baseUrl}/file/{code}{.ext}
 *
 * 仅用于「取数据」：客户端凭文件 md5 + 项目 V3 secret 在本地直接拼出临时地址，
 * 不必再请求 /v3/file/token/temp_url 或 md5_batch 换取 URL。图片请求到达 Nginx 后，
 * auth_request 会调用 AossTGW /v3/file/delivery/check 校验签名、过期时间、
 * Bucket 的 file_max_ttl 与软删状态，再由 Nginx 交付真实 path。
 *
 * 上传 token 不适用本算法，仍必须通过 getUploadToken / getUploadUrl 由服务端签发。
 * secret 同时是 V3 信封鉴权密钥，下发前请确认可接受「整枚 secret 轮换」的失效粒度。
 */
class Pickup
{
    /** 与 AossTGW app/v3/file/delivery.go 的 unsafeURLExtensions 保持一致 */
    private const UNSAFE_EXTS = [
        'svg', 'svgz', 'html', 'htm', 'xhtml', 'shtml',
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phps',
        'js', 'mjs', 'cjs', 'jsx', 'ts', 'tsx', 'vbs', 'vba',
        'jsp', 'jspx', 'asp', 'aspx', 'asa', 'cer', 'cgi', 'fcgi',
        'pl', 'py', 'rb', 'sh', 'bash', 'zsh', 'bat', 'cmd', 'ps1',
        'exe', 'msi', 'com', 'scr', 'dll', 'so', 'swf',
        'css', 'scss', 'less', 'htaccess', 'htpasswd',
    ];

    /** 在本地计算基于 md5 的取件码；输入非法时返回空串。 */
    public static function code(string $fileMd5, int $end, string $secret): string
    {
        $md5 = strtolower(trim($fileMd5));
        if ($secret === '' || $end <= 0 || preg_match('/^[0-9a-f]{32}$/', $md5) !== 1) {
            return '';
        }
        $sign = md5($end . '|' . $md5 . '|' . $secret);
        $payload = $end . '|' . $md5 . '|' . $sign;
        return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    }

    /** 在本地拼出完整临时取件地址；$baseUrl 为空时返回空串。 */
    public static function fileUrl(string $baseUrl, string $fileMd5, int $end, string $secret, string $ext = ''): string
    {
        $code = self::code($fileMd5, $end, $secret);
        $base = rtrim(trim($baseUrl), '/');
        if ($code === '' || $base === '') {
            return '';
        }
        $suffix = strtolower(trim($ext));
        if ($suffix !== '' && $suffix[0] !== '.') {
            $suffix = '.' . $suffix;
        }
        if ($suffix !== '' && (
            preg_match('/^\.[A-Za-z0-9]{1,10}$/', $suffix) !== 1 ||
            in_array(substr($suffix, 1), self::UNSAFE_EXTS, true)
        )) {
            $suffix = '';
        }
        return $base . '/file/' . $code . $suffix;
    }
}
