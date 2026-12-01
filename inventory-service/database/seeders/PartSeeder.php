<?php

namespace Database\Seeders;

use App\Enums\PartType;
use App\Models\Part;
use Illuminate\Database\Seeder;

class PartSeeder extends Seeder
{
    /**
     * Linh kiện mẫu; "Mainboard" chỉ còn 1 để thử tranh chấp linh kiện cuối.
     * Tồn kho chỉ đặt khi tạo mới (seed lại khi khởi động lại không làm lệch kho so với các lượt giữ); giữ các chỉnh sửa danh mục của quản trị viên.
     *
     * @return void
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Màn hình', 'available' => 10, 'type' => PartType::DISPLAY->value, 'brand' => 'Samsung', 'price' => 1850000, 'description' => 'Tấm nền màn hình laptop'],
            ['name' => 'Pin', 'available' => 5, 'type' => PartType::POWER->value, 'brand' => 'Panasonic', 'price' => 450000, 'description' => 'Pin Li-ion cho laptop'],
            ['name' => 'Mainboard', 'available' => 1, 'type' => PartType::BOARD->value, 'brand' => 'Foxconn', 'price' => 2900000, 'description' => 'Bo mạch chủ chính hãng'],
            ['name' => 'Camera', 'available' => 0, 'type' => PartType::CAMERA->value, 'brand' => 'Sony', 'price' => 780000, 'description' => 'Cụm webcam tích hợp laptop'],
            ['name' => 'RAM DDR4 8GB', 'available' => 20, 'type' => PartType::RAM->value, 'brand' => 'Kingston', 'price' => 890000, 'description' => 'RAM laptop DDR4 3200 MHz'],
            ['name' => 'SSD NVMe 256GB', 'available' => 12, 'type' => PartType::STORAGE->value, 'brand' => 'Samsung', 'price' => 1150000, 'description' => 'Ổ SSD M.2 NVMe PCIe 3.0'],
            ['name' => 'HDD 1TB', 'available' => 6, 'type' => PartType::STORAGE->value, 'brand' => 'Seagate', 'price' => 1350000, 'description' => 'Ổ cứng 2.5 inch 5400 rpm'],
            ['name' => 'Bàn phím laptop', 'available' => 15, 'type' => PartType::INPUT->value, 'brand' => 'Dell', 'price' => 420000, 'description' => 'Bàn phím thay thế có đèn nền'],
            ['name' => 'Quạt tản nhiệt', 'available' => 25, 'type' => PartType::COOLING->value, 'brand' => 'Cooler Master', 'price' => 180000, 'description' => 'Quạt tản nhiệt CPU 5V'],
            ['name' => 'Sạc 65W', 'available' => 30, 'type' => PartType::POWER->value, 'brand' => 'Anker', 'price' => 560000, 'description' => 'Củ sạc nhanh USB-C 65W'],
            ['name' => 'Loa', 'available' => 18, 'type' => PartType::AUDIO->value, 'brand' => 'JBL', 'price' => 150000, 'description' => 'Cặp loa trong 2W'],
            ['name' => 'Cổng sạc Type-C', 'available' => 40, 'type' => PartType::IO->value, 'brand' => 'Foxconn', 'price' => 95000, 'description' => 'Cụm cổng sạc USB-C']
        ] as $part) {
            $model = Part::query()->firstOrCreate(['name' => $part['name']], $part);
            // Bổ sung thông tin cho dữ liệu có trước migration danh mục.
            if ($model->type === null) {
                unset($part['available']);
                $model->update($part);
            }
        }

        // Giá mẫu bằng VND. Số lượng chỉ tăng khi quản trị viên nhập kho.
        foreach ([
            PartType::LAPTOP->value => ['Laptop văn phòng 14 inch' => 12_000_000],
            PartType::WINDOWS->value => ['Bản quyền Windows 11 Pro' => 4_000_000],
            PartType::DESKTOP->value => ['Bộ PC văn phòng' => 8_000_000],
            PartType::AGENT_COMPUTER->value => ['Bộ PC Agent Computer' => 15_000_000],
            PartType::GAMING_GEAR->value => ['Chuột gaming USB' => 450_000],
            PartType::BOARD->value => [
                'Bo mạch chủ microATX' => 1_950_000,
            ],
            PartType::POWER->value => [
                'Pin CMOS CR2032' => 20_000,
                'Sạc laptop đầu tròn 90 W' => 420_000,
            ],
            PartType::STORAGE->value => [
                'SSD SATA 2.5 inch 512 GB' => 850_000,
                'HDD máy bàn 3.5 inch 2 TB' => 1_650_000,
            ],
            PartType::DISPLAY->value => [
                'Màn hình máy bàn IPS 24 inch' => 2_450_000,
            ],
            PartType::CAMERA->value => [
                'Webcam USB Full HD' => 390_000,
            ],
            PartType::ACCESSORY->value => [
                'Hộp đựng ổ cứng USB 2.5 inch' => 160_000,
            ],
            PartType::CPU->value => [
                'CPU máy bàn socket AM4' => 1_850_000,
                'CPU máy bàn socket LGA1700' => 2_600_000,
            ],
            PartType::GPU->value => [
                'Card đồ họa PCIe 8 GB' => 4_200_000,
            ],
            PartType::RAM->value => [
                'RAM DDR5 DIMM 16 GB' => 1_250_000,
                'RAM DDR5 SO-DIMM 16 GB' => 1_300_000,
                'RAM DDR4 DIMM 8 GB' => 490_000,
            ],
            PartType::PSU->value => [
                'Nguồn ATX 550 W' => 950_000,
                'Nguồn SFX 650 W' => 1_850_000,
            ],
            PartType::COOLING->value => [
                'Tản nhiệt khí CPU dạng tháp' => 480_000,
                'Tản nhiệt nước AIO 240 mm' => 1_650_000,
                'Quạt thùng máy 120 mm' => 120_000,
                'Cụm ống đồng tản nhiệt laptop' => 450_000,
            ],
            PartType::CHASSIS->value => [
                'Vỏ máy bàn microATX' => 650_000,
                'Cặp bản lề laptop' => 180_000,
                'Nắp lưng màn hình laptop' => 380_000,
                'Vỏ đáy laptop' => 320_000,
                'Khung bàn phím laptop' => 350_000,
            ],
            PartType::NETWORK->value => [
                'Card Wi-Fi và Bluetooth M.2' => 360_000,
                'Card mạng Ethernet PCIe' => 290_000,
                'Bộ anten Wi-Fi laptop' => 85_000,
            ],
            PartType::AUDIO->value => [
                'Micro tích hợp laptop' => 95_000,
                'Card âm thanh USB' => 170_000,
                'Tai nghe có micro' => 320_000,
            ],
            PartType::INPUT->value => [
                'Touchpad laptop' => 310_000,
                'Chuột quang USB' => 110_000,
                'Bàn phím USB' => 190_000,
            ],
            PartType::CABLE->value => [
                'Cáp màn hình laptop eDP' => 160_000,
                'Cáp dữ liệu SATA' => 35_000,
                'Cáp HDMI' => 95_000,
                'Cáp DisplayPort' => 130_000,
                'Cáp phím mềm laptop' => 65_000,
                'Cáp nguồn CPU EPS 8 pin' => 95_000,
            ],
            PartType::IO->value => [
                'Bo cổng USB laptop' => 240_000,
                'Jack nguồn DC laptop' => 85_000,
                'Bo nút nguồn laptop' => 140_000,
                'Bộ cổng USB mặt trước thùng máy' => 150_000,
            ],
            PartType::EXPANSION->value => [
                'Card mở rộng USB PCIe' => 390_000,
                'Card chuyển M.2 NVMe sang PCIe' => 145_000,
                'Dock USB-C đa cổng' => 650_000,
            ],
            PartType::OPTICAL->value => [
                'Ổ DVD-RW SATA' => 280_000,
                'Đầu đọc thẻ SD USB' => 125_000,
            ],
            PartType::MOUNTING->value => [
                'Bộ ốc và chân đế bo mạch chủ' => 55_000,
                'Khay gắn ổ 2.5 inch' => 75_000,
                'Vít cố định SSD M.2' => 15_000,
            ],
            PartType::THERMAL->value => [
                'Keo tản nhiệt CPU' => 95_000,
                'Miếng đệm dẫn nhiệt 1 mm' => 65_000,
            ],
        ] as $type => $items) {
            foreach ($items as $name => $price) {
                Part::query()->firstOrCreate(['name' => $name], [
                    'type' => $type,
                    'price' => $price,
                    'available' => 0,
                ]);
            }
        }
    }
}
