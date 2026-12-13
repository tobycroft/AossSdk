<?php

namespace Tobycroft\AossSdk\V3;

/**
 * POST /v3/file/token/md5_batch 的响应（v1.34.0+）
 *
 * items 顺序与服务端返回一致，每项包含：
 *   md5 / bucket / ttl / exists / path / url / surl / file_url / file_expired_at / error / file
 *
 * exists=false 表示该 md5 在该 Bucket 下没有文件，或该项因参数/Bucket 未授权而失败
 * （此时 error 有说明），不会影响同批其它项。
 */
class FileHashBatchRet
{
    public mixed $error = null;
    public int $total = 0;
    public int $exists = 0;
    /** @var FileHashItem[] */
    public array $items = [];

    public function __construct($response)
    {
        $json = json_decode((string)$response, true);
        if (empty($json) || !isset($json['code'])) {
            $this->error = $response;
            return;
        }
        if ((int)$json['code'] !== 0) {
            $this->error = $json['echo'] ?? 'unknown error';
            return;
        }
        $data = $json['data'] ?? [];
        $this->total = (int)($data['total'] ?? 0);
        $this->exists = (int)($data['exists'] ?? 0);
        foreach ((array)($data['items'] ?? []) as $item) {
            if (is_array($item)) {
                $this->items[] = new FileHashItem($item);
            }
        }
    }

    public static function fromError(mixed $error): self
    {
        $ret = new self('');
        $ret->error = $error;
        return $ret;
    }

    public function isSuccess(): bool
    {
        return empty($this->error);
    }

    public function getError(): mixed
    {
        return $this->error;
    }

    /**
     * 按 md5（可选 bucket）取单条结果，未找到返回 null。
     * 同一个 md5 可能分布在多个 Bucket，跨 Bucket 时请传 $bucket 区分。
     */
    public function item(string $md5, string $bucket = ''): ?FileHashItem
    {
        $md5 = strtolower(trim($md5));
        foreach ($this->items as $item) {
            if ($item->md5 !== $md5) {
                continue;
            }
            if ($bucket === '' || $item->bucket === $bucket) {
                return $item;
            }
        }
        return null;
    }

    /** 指定 md5 是否在系统中存在（未命中或该项失败都返回 false）。 */
    public function hit(string $md5, string $bucket = ''): bool
    {
        $item = $this->item($md5, $bucket);
        return $item !== null && $item->exists;
    }
}
