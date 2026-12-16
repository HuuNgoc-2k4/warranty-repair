<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Ngắt mạch cho lời gọi sang dịch vụ khác: lỗi liên tiếp quá ngưỡng thì mở mạch và từ chối ngay (không chờ timeout) trong một khoảng ngắn.
 * Hết khoảng đó mạch tự "nửa mở": cho thử lại, một lần lỗi nữa là mở lại ngay, một lần thành công là đóng hẳn.
 * Trạng thái nằm trong Cache nên dùng chung giữa các worker php-fpm / artisan serve.
 */
class CircuitBreaker
{
    public const FAILURE_THRESHOLD = 5;

    public const FAILURE_WINDOW_SECONDS = 60;

    public const OPEN_SECONDS = 20;

    /**
     * @param string $service
     * @return bool
     */
    public function isOpen(string $service): bool
    {
        return Cache::has($this->key($service, 'open'));
    }

    /**
     * Ghi nhận một lần lỗi (mất kết nối, timeout, 5xx), đủ ngưỡng thì mở mạch.
     *
     * @param string $service
     * @return void
     */
    public function recordFailure(string $service): void
    {
        $failures = $this->key($service, 'failures');
        Cache::add($failures, 0, self::FAILURE_WINDOW_SECONDS);
        if ((int) Cache::increment($failures) >= self::FAILURE_THRESHOLD) {
            Cache::put($this->key($service, 'open'), true, self::OPEN_SECONDS);
        }
    }

    /**
     * Dịch vụ phản hồi bình thường (kể cả 4xx nghiệp vụ) nên xóa bộ đếm lỗi.
     *
     * @param string $service
     * @return void
     */
    public function recordSuccess(string $service): void
    {
        Cache::forget($this->key($service, 'failures'));
        Cache::forget($this->key($service, 'open'));
    }

    /**
     * @param string $service
     * @param string $suffix
     * @return string
     */
    protected function key(string $service, string $suffix): string
    {
        return "circuit:{$service}:{$suffix}";
    }
}
