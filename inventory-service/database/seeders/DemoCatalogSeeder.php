<?php

namespace Database\Seeders;

use App\Enums\PartType;
use App\Models\Part;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoCatalogSeeder extends Seeder
{
    private const TARGET = 100;

    public function run(): void
    {
        $families = [
            PartType::LAPTOP->value => [12_000_000, ['Laptop văn phòng 14 inch', 'Laptop đồ họa 16 inch', 'Laptop học tập 15 inch', 'Laptop siêu nhẹ 13 inch']],
            PartType::WINDOWS->value => [3_000_000, ['Giấy phép Windows 11 Pro', 'Giấy phép Windows 11 Home', 'Gói cài đặt Windows', 'Gói khôi phục Windows']],
            PartType::DESKTOP->value => [8_000_000, ['PC văn phòng', 'PC đồ họa', 'PC chơi game', 'Mini PC']],
            PartType::AGENT_COMPUTER->value => [15_000_000, ['Agent Computer Mini', 'Agent Computer Tower', 'Agent Computer Workstation', 'Agent Computer Compact']],
            PartType::GAMING_GEAR->value => [450_000, ['Chuột gaming', 'Bàn phím cơ gaming', 'Tai nghe gaming', 'Bàn di chuột gaming']],
            PartType::DISPLAY->value => [1_800_000, ['Màn hình IPS 24 inch', 'Màn hình IPS 27 inch', 'Tấm nền laptop 14 inch', 'Tấm nền laptop 15 inch']],
            PartType::POWER->value => [420_000, ['Pin laptop', 'Adapter USB-C 65 W', 'Sạc laptop 90 W', 'Pin CMOS có dây']],
            PartType::BOARD->value => [2_000_000, ['Bo mạch chủ ATX', 'Bo mạch chủ microATX', 'Bo mạch chủ Mini-ITX', 'Bo mạch chủ laptop']],
            PartType::STORAGE->value => [1_000_000, ['SSD NVMe 512 GB', 'SSD SATA 1 TB', 'HDD 2 TB', 'SSD ngoài USB-C']],
            PartType::CAMERA->value => [390_000, ['Webcam Full HD', 'Camera laptop HD', 'Webcam góc rộng', 'Webcam có micro']],
            PartType::CPU->value => [2_300_000, ['CPU máy bàn 4 nhân', 'CPU máy bàn 6 nhân', 'CPU máy bàn 8 nhân', 'CPU máy trạm 12 nhân']],
            PartType::GPU->value => [4_200_000, ['Card đồ họa 4 GB', 'Card đồ họa 8 GB', 'Card đồ họa 12 GB', 'Card đồ họa 16 GB']],
            PartType::RAM->value => [850_000, ['RAM DDR4 DIMM 8 GB', 'RAM DDR4 SO-DIMM 16 GB', 'RAM DDR5 DIMM 32 GB', 'RAM DDR5 SO-DIMM 16 GB']],
            PartType::PSU->value => [950_000, ['Nguồn ATX 550 W', 'Nguồn ATX 750 W', 'Nguồn SFX 650 W', 'Nguồn Flex ATX 350 W']],
            PartType::COOLING->value => [320_000, ['Quạt PWM 120 mm', 'Tản nhiệt khí CPU', 'Tản nhiệt nước 240 mm', 'Cụm quạt laptop']],
            PartType::CHASSIS->value => [450_000, ['Vỏ máy Mini-ITX', 'Thùng máy ATX', 'Khung laptop', 'Cặp bản lề laptop']],
            PartType::NETWORK->value => [300_000, ['Card Ethernet PCIe', 'Card Wi-Fi M.2', 'Adapter Bluetooth USB', 'Anten Wi-Fi laptop']],
            PartType::AUDIO->value => [250_000, ['Micro USB', 'Loa laptop', 'Card âm thanh USB', 'Tai nghe có dây']],
            PartType::INPUT->value => [250_000, ['Bàn phím USB', 'Chuột không dây', 'Touchpad laptop', 'Bàn phím laptop']],
            PartType::CABLE->value => [80_000, ['Cáp HDMI', 'Cáp DisplayPort', 'Cáp SATA', 'Cáp màn hình eDP']],
            PartType::IO->value => [150_000, ['Bo cổng USB', 'Bo nút nguồn', 'Jack nguồn DC', 'Bo âm thanh mặt trước']],
            PartType::EXPANSION->value => [350_000, ['Card mở rộng USB', 'Dock USB-C', 'Card chuyển NVMe', 'Bộ chuyển SATA USB']],
            PartType::OPTICAL->value => [200_000, ['Ổ DVD-RW SATA', 'Ổ DVD gắn ngoài', 'Đầu đọc thẻ SD', 'Đầu đọc microSD']],
            PartType::MOUNTING->value => [50_000, ['Khay ổ 2.5 inch', 'Bộ vít M.2', 'Bộ chân đế bo mạch', 'Giá đỡ card đồ họa']],
            PartType::THERMAL->value => [90_000, ['Keo tản nhiệt CPU', 'Miếng dẫn nhiệt 1 mm', 'Miếng dẫn nhiệt 2 mm', 'Tấm dẫn nhiệt SSD']],
            PartType::ACCESSORY->value => [120_000, ['Hộp ổ cứng 2.5 inch', 'Giá đỡ laptop', 'Bộ vệ sinh máy tính', 'Túi chống sốc laptop']],

        ];

        DB::transaction(function () use ($families) {
            foreach ($families as $type => [$basePrice, $names]) {
                $missing = self::TARGET - Part::where('type', $type)->where('is_active', true)->count();
                if ($missing <= 0) {
                    continue;
                }
                $prefix = "AT-{$type}-";
                $existing = Part::where('name', 'like', "%{$prefix}%")->pluck('name')->flip();
                $items = [];
                for ($i = 0; count($items) < $missing; $i++) {
                    $name = sprintf('%s · %s%03d', $names[$i % count($names)], $prefix, $i + 1);
                    if ($existing->has($name)) {
                        continue;
                    }
                    $items[] = [
                        'name' => $name,
                        'type' => $type,
                        'price' => $basePrice + $i * 1000,
                        'available' => 0,
                        'description' => 'Sản phẩm mẫu dùng cho danh mục kho.',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                Part::insert($items);
            }
        });
    }
}
