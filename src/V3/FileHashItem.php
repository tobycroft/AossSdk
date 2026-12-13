<?php

namespace Tobycroft\AossSdk\V3;

/**
 * 批量 MD5 查询（POST /v3/file/token/md5_batch）的单条结果。
 *
 * 字段口径与 FileHashRet 一致：ttl=0 时 file_url 为 attachment 永久地址，
 * ttl>0 时为有效期 ttl 秒的 file 临时地址。exists=false 且 error 非空表示该项失败。
 */
class FileHashItem
{
    public string $md5 = '';
    public string $bucket = '';
    public int $ttl = 0;
    public bool $exists = false;
    public string $path = '';
    public string $url = '';
    public string $surl = '';
    public string $file_url = '';
    public int $file_expired_at = 0;
    public mixed $error = null;
    /** 原始文件信息，字段与 FileHashRet 一致，未命中时为空数组 */
    public array $file = [];

    public function __construct(array $data)
    {
        $this->md5 = (string)($data['md5'] ?? '');
        $this->bucket = (string)($data['bucket'] ?? '');
        $this->ttl = (int)($data['ttl'] ?? 0);
        $this->exists = (bool)($data['exists'] ?? false);
        $this->path = (string)($data['path'] ?? '');
        $this->url = (string)($data['url'] ?? '');
        $this->surl = (string)($data['surl'] ?? '');
        $this->file_url = (string)($data['file_url'] ?? '');
        $this->file_expired_at = (int)($data['file_expired_at'] ?? 0);
        $error = $data['error'] ?? '';
        $this->error = $error === '' ? null : $error;
        $this->file = is_array($data['file'] ?? null) ? $data['file'] : [];
    }

    public function isSuccess(): bool
    {
        return empty($this->error);
    }

    public function getError(): mixed
    {
        return $this->error;
    }
}
