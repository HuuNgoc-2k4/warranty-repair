<?php

namespace App\Enums;

enum PartType: string
{
    case LAPTOP = 'LAPTOP';
    case WINDOWS = 'WINDOWS';
    case DESKTOP = 'DESKTOP';
    case AGENT_COMPUTER = 'AGENT_COMPUTER';
    case GAMING_GEAR = 'GAMING_GEAR';
    case DISPLAY = 'DISPLAY';
    case POWER = 'POWER';
    case BOARD = 'BOARD';
    case STORAGE = 'STORAGE';
    case CAMERA = 'CAMERA';
    case CPU = 'CPU';
    case GPU = 'GPU';
    case RAM = 'RAM';
    case PSU = 'PSU';
    case COOLING = 'COOLING';
    case CHASSIS = 'CHASSIS';
    case NETWORK = 'NETWORK';
    case AUDIO = 'AUDIO';
    case INPUT = 'INPUT';
    case CABLE = 'CABLE';
    case IO = 'IO';
    case EXPANSION = 'EXPANSION';
    case OPTICAL = 'OPTICAL';
    case MOUNTING = 'MOUNTING';
    case THERMAL = 'THERMAL';
    case ACCESSORY = 'ACCESSORY';

    /** Các nhóm hiển thị trên thanh lọc nhanh của kho. */
    public const QUICK_FILTERS = [
        'Laptop' => [self::LAPTOP],
        'Phần mềm Windows' => [self::WINDOWS],
        'MAIN' => [self::BOARD],
        'CPU' => [self::CPU],
        'RAM' => [self::RAM],
        'VGA' => [self::GPU],
        'Bộ PC' => [self::DESKTOP],
        'Agent Computer' => [self::AGENT_COMPUTER],
        'Ổ cứng' => [self::STORAGE],
        'Case' => [self::CHASSIS],
        'Màn hình' => [self::DISPLAY],
        'Gaming Gear' => [self::GAMING_GEAR],
        'Tản nhiệt' => [self::COOLING, self::THERMAL],
    ];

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
            self::LAPTOP => 'Laptop',
            self::WINDOWS => 'Phần mềm Windows',
            self::DESKTOP => 'Bộ PC',
            self::AGENT_COMPUTER => 'Agent Computer',
            self::GAMING_GEAR => 'Gaming Gear',
            self::DISPLAY => 'Màn hình',
            self::POWER => 'Pin & sạc',
            self::BOARD => 'Bo mạch',
            self::STORAGE => 'Ổ lưu trữ (SSD, HDD)',
            self::CAMERA => 'Camera',
            self::CPU => 'Bộ xử lý (CPU)',
            self::GPU => 'Card đồ họa (GPU)',
            self::RAM => 'Bộ nhớ RAM',
            self::PSU => 'Bộ nguồn máy bàn (PSU)',
            self::COOLING => 'Tản nhiệt & quạt',
            self::CHASSIS => 'Vỏ máy, khung & bản lề',
            self::NETWORK => 'Mạng & kết nối không dây',
            self::AUDIO => 'Âm thanh & micro',
            self::INPUT => 'Bàn phím, chuột & touchpad',
            self::CABLE => 'Cáp & đầu nối',
            self::IO => 'Cổng giao tiếp & bo mạch phụ',
            self::EXPANSION => 'Card mở rộng & bộ chuyển đổi',
            self::OPTICAL => 'Ổ đĩa quang & đầu đọc thẻ',
            self::MOUNTING => 'Ốc, khay & phụ kiện lắp ráp',
            self::THERMAL => 'Vật tư truyền nhiệt',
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
            self::INPUT, self::ACCESSORY => 'keyboard.svg',
            default => self::PLACEHOLDER_IMAGE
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
