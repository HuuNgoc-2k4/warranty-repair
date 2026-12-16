<?php

namespace Database\Seeders;

use App\Enums\PartType;
use App\Enums\StockMovementType;
use App\Models\Part;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;

class PartSeeder extends Seeder
{
    /**
     * Linh kiện mẫu; "Mainboard" chỉ còn 1 để thử tranh chấp linh kiện cuối.
     * Tồn kho chỉ đặt khi tạo mới (seed lại khi khởi động lại không làm lệch kho so với các lượt giữ); thông tin danh mục thì cập nhật mỗi lần.
     *
     * @return void
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Màn hình', 'available' => 10, 'type' => PartType::DISPLAY->value, 'brand' => 'Samsung', 'price' => 1850000, 'description' => 'Màn hình OLED 6.1 inch thay thế'],
            ['name' => 'Pin', 'available' => 5, 'type' => PartType::POWER->value, 'brand' => 'Panasonic', 'price' => 450000, 'description' => 'Pin Li-ion 3000 mAh'],
            ['name' => 'Mainboard', 'available' => 1, 'type' => PartType::BOARD->value, 'brand' => 'Foxconn', 'price' => 2900000, 'description' => 'Bo mạch chủ chính hãng'],
            ['name' => 'Camera', 'available' => 0, 'type' => PartType::CAMERA->value, 'brand' => 'Sony', 'price' => 780000, 'description' => 'Cảm biến camera sau 12 MP'],
            ['name' => 'RAM DDR4 8GB', 'available' => 20, 'type' => PartType::STORAGE->value, 'brand' => 'Kingston', 'price' => 890000, 'description' => 'RAM laptop DDR4 3200 MHz'],
            ['name' => 'SSD NVMe 256GB', 'available' => 12, 'type' => PartType::STORAGE->value, 'brand' => 'Samsung', 'price' => 1150000, 'description' => 'Ổ SSD M.2 NVMe PCIe 3.0'],
            ['name' => 'HDD 1TB', 'available' => 6, 'type' => PartType::STORAGE->value, 'brand' => 'Seagate', 'price' => 1350000, 'description' => 'Ổ cứng 2.5 inch 5400 rpm'],
            ['name' => 'Bàn phím laptop', 'available' => 15, 'type' => PartType::ACCESSORY->value, 'brand' => 'Dell', 'price' => 420000, 'description' => 'Bàn phím thay thế có đèn nền'],
            ['name' => 'Quạt tản nhiệt', 'available' => 25, 'type' => PartType::ACCESSORY->value, 'brand' => 'Cooler Master', 'price' => 180000, 'description' => 'Quạt tản nhiệt CPU 5V'],
            ['name' => 'Sạc 65W', 'available' => 30, 'type' => PartType::POWER->value, 'brand' => 'Anker', 'price' => 560000, 'description' => 'Củ sạc nhanh USB-C 65W'],
            ['name' => 'Loa', 'available' => 18, 'type' => PartType::ACCESSORY->value, 'brand' => 'JBL', 'price' => 150000, 'description' => 'Cặp loa trong 2W'],
            ['name' => 'Cổng sạc Type-C', 'available' => 40, 'type' => PartType::ACCESSORY->value, 'brand' => 'Foxconn', 'price' => 95000, 'description' => 'Cụm cổng sạc USB-C']
        ] as $part) {
            $stock = ['available' => $part['available']];
            unset($part['available']);
            $model = Part::query()->firstOrCreate(['name' => $part['name']], $stock);
            $model->update($part);
            if ($model->wasRecentlyCreated && $stock['available'] > 0) {
                StockMovement::query()->create([
                    'part_id' => $model->id,
                    'type' => StockMovementType::INITIAL->value,
                    'quantity' => $stock['available'],
                    'balance_after' => $stock['available'],
                    'actor' => 'seed',
                    'note' => 'Dữ liệu mẫu'
                ]);
            }
        }
    }
}
