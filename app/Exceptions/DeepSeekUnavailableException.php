<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * DeepSeek từ chối TOÀN BỘ yêu cầu vì lý do tài khoản (hết số dư 402, sai key 401, bị chặn 403),
 * không phải lỗi riêng của một ảnh — gọi tiếp chỉ tốn request vô ích, nên lệnh phải dừng ngay.
 */
class DeepSeekUnavailableException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }

    public function isBalance(): bool
    {
        return $this->status === 402;
    }
}
