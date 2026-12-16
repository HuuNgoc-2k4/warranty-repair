<?php

namespace App\Repositories;

use App\Models\Device;
use Illuminate\Database\Eloquent\Collection;

class DeviceRepository
{
    /**
     * @param string $serial
     * @return Device|null
     */
    public function findBySerial(string $serial): ?Device
    {
        return Device::query()->where('serial', $serial)->first();
    }

    /**
     * @param array $data
     * @return Device
     */
    public function create(array $data): Device
    {
        // refresh để nạp giá trị mặc định do DB đặt (repair_count = 0)
        return Device::query()->create($data)->refresh();
    }

    /**
     * Tăng số lần sửa bảo hành nguyên tử (không đọc-rồi-ghi nên hai lần sửa song song không mất lần nào).
     *
     * @param Device $device
     * @return void
     */
    public function incrementRepairCount(Device $device): void
    {
        $device->increment('repair_count');
    }

    /**
     * @return Collection
     */
    public function all(): Collection
    {
        return Device::query()->orderBy('serial')->get();
    }
}
