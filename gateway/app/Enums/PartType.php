<?php

namespace App\Enums;

enum PartType: string
{
    case DISPLAY = 'DISPLAY';
    case POWER = 'POWER';
    case BOARD = 'BOARD';
    case STORAGE = 'STORAGE';
    case CAMERA = 'CAMERA';
    case ACCESSORY = 'ACCESSORY';

    /**
     * Ảnh dự phòng khi không có loại hợp lệ.
     */
    public const PLACEHOLDER_IMAGE = 'placeholder.svg';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::DISPLAY => 'Màn hình',
            self::POWER => 'Pin & sạc',
            self::BOARD => 'Bo mạch',
            self::STORAGE => 'Bộ nhớ & lưu trữ',
            self::CAMERA => 'Camera',
            self::ACCESSORY => 'Phụ kiện khác'
        };
    }

    /**
     * Ảnh mẫu dùng khi linh kiện không có ảnh tải lên.
     *
     * @return string
     */
    public function sampleImage(): string
    {
        return match ($this) {
            self::DISPLAY => 'screen.svg',
            self::POWER => 'battery.svg',
            self::BOARD => 'mainboard.svg',
            self::STORAGE => 'ssd.svg',
            self::CAMERA => 'camera.svg',
            self::ACCESSORY => 'keyboard.svg'
        };
    }

    /**
     * URL ảnh của linh kiện: ảnh tải lên (qua gateway chuyển tiếp từ Inventory) nếu có, không thì ảnh mẫu theo loại.
     *
     * @param array $part Linh kiện từ Inventory (id, image, type)
     * @return string
     */
    public static function imageUrl(array $part): string
    {
        if (!empty($part['image'])) {
            // ?v=tên-file để đổi ảnh thì trình duyệt không dùng bản cache cũ
            return route('inventory.image', ['id' => $part['id'], 'v' => basename($part['image'])]);
        }
        $file = self::tryFrom((string) ($part['type'] ?? ''))?->sampleImage() ?? self::PLACEHOLDER_IMAGE;

        return asset('images/parts/'.$file);
    }
}
