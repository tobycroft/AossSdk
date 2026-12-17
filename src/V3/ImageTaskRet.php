<?php

namespace Tobycroft\AossSdk\V3;

/**
 * AI 生图任务查询结果。
 *
 * 任务 completed 时 image / file_url 为 image 站的 /file/ 临时地址，
 * 可直接交给前端展示；未完成则为空，调用方按 status 决定是否继续轮询。
 */
class ImageTaskRet extends AiRet
{
    public function getTaskId(): string
    {
        return (string)($this->dataArray()['task_id'] ?? '');
    }

    public function getStatus(): string
    {
        return (string)($this->dataArray()['status'] ?? '');
    }

    /** 任务是否完成且已拿到图片临时地址 */
    public function isDone(): bool
    {
        return $this->isSuccess() && $this->getStatus() === 'completed'
            && ($this->getImage() !== '' || $this->getFileUrl() !== '');
    }

    /** /file/ 永久虚拟地址（image 站 attachment） */
    public function getImage(): string
    {
        return (string)($this->dataArray()['image'] ?? '');
    }

    /** /file/ 时效签名地址（优先使用） */
    public function getFileUrl(): string
    {
        return (string)($this->dataArray()['file_url'] ?? '');
    }

    /** 返回可直接展示的图片地址 */
    public function getImageUrl(): string
    {
        $url = $this->getFileUrl();
        return $url !== '' ? $url : $this->getImage();
    }

    public function getExpiresIn(): int
    {
        return (int)($this->dataArray()['expires_in'] ?? 0);
    }

    public function getExpiredAt(): int
    {
        return (int)($this->dataArray()['expired_at'] ?? 0);
    }

    public function getError(): mixed
    {
        $error = (string)($this->dataArray()['error'] ?? '');
        return $error !== '' ? $error : parent::getError();
    }

    private function dataArray(): array
    {
        return is_array($this->data) ? $this->data : [];
    }
}
