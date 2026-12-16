<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Kênh gửi (Telegram) không nhận được tin; bản ghi vẫn được lưu để bên gọi gửi lại cùng event_id.
 */
class DeliveryFailedException extends RuntimeException
{
}
