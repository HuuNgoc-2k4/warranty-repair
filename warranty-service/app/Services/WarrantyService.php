<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Device;
use App\Repositories\DeviceRepository;
use App\Repositories\WarrantyRepairRepository;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class WarrantyService
{
    /**
     * Số lần sửa miễn phí tối đa trong thời hạn bảo hành.
     */
    public const MAX_FREE_REPAIRS = 3;

    /**
     * @param DeviceRepository $devices
     * @param WarrantyRepairRepository $repairs
     */
    public function __construct(
        protected DeviceRepository $devices,
        protected WarrantyRepairRepository $repairs
    ) {
    }

    /**
     * Đăng ký thiết bị mới; serial đã có thì báo trùng.
     *
     * @param array $data serial, model, purchase_date, warranty_months
     * @return array
     * @throws BusinessException
     */
    public function register(array $data): array
    {
        try {
            return $this->describe($this->devices->create($data));
        } catch (UniqueConstraintViolationException) {
            throw new BusinessException('Serial đã được đăng ký.', 'device_exists', 409);
        }
    }

    /**
     * Sửa thông tin thiết bị (không đổi serial và không sửa số lần đã sửa, số đó chỉ tăng qua recordRepair).
     *
     * @param string $serial
     * @param array $data model, purchase_date, warranty_months
     * @return array
     * @throws BusinessException
     */
    public function update(string $serial, array $data): array
    {
        $device = $this->findDevice($serial);
        $device->update($data);

        return $this->describe($device->refresh());
    }

    /**
     * Ghi nhận một lần sửa bảo hành đã hoàn tất. Idempotent theo ref: gửi lại cùng ref không đếm thêm.
     *
     * @param string $serial
     * @param string $ref
     * @return array{device: array, created: bool}
     * @throws BusinessException
     */
    public function recordRepair(string $serial, string $ref): array
    {
        $device = $this->findDevice($serial);
        if ($this->repairs->findByRef($ref)) {
            return ['device' => $this->describe($device), 'created' => false];
        }

        try {
            DB::transaction(function () use ($device, $ref) {
                $this->repairs->create(['serial' => $device->serial, 'ref' => $ref]);
                $this->devices->incrementRepairCount($device);
            });
        } catch (UniqueConstraintViolationException) {
            // Cùng ref chạy song song: bản kia đã đếm, transaction này đã rollback
            return ['device' => $this->describe($device->refresh()), 'created' => false];
        }

        return ['device' => $this->describe($device->refresh()), 'created' => true];
    }

    /**
     * Danh sách thiết bị kèm tình trạng bảo hành hiện tại.
     *
     * @return array
     */
    public function listDevices(): array
    {
        return $this->devices->all()->map(fn (Device $device) => $this->describe($device))->all();
    }

    /**
     * Tra cứu bảo hành theo serial.
     *
     * @param string $serial
     * @return array
     * @throws BusinessException
     */
    public function check(string $serial): array
    {
        return $this->describe($this->findDevice($serial));
    }

    /**
     * @param string $serial
     * @return Device
     * @throws BusinessException
     */
    protected function findDevice(string $serial): Device
    {
        $device = $this->devices->findBySerial($serial);
        if (!$device) {
            throw new BusinessException('Không tìm thấy thiết bị theo serial.', 'device_not_found', 404);
        }

        return $device;
    }

    /**
     * Còn bảo hành khi chưa quá hạn (hôm nay chưa vượt ngày hết hạn) VÀ chưa dùng hết số lần sửa miễn phí.
     * invalid_reason cho biết vì sao không còn bảo hành: expired | repair_limit_reached (hết hạn được xét trước).
     *
     * @param Device $device
     * @return array
     */
    protected function describe(Device $device): array
    {
        $expiresAt = $device->purchase_date->copy()->addMonthsNoOverflow($device->warranty_months);
        $expired = now()->startOfDay()->greaterThan($expiresAt);
        $limitReached = $device->repair_count >= self::MAX_FREE_REPAIRS;

        return [
            'serial' => $device->serial,
            'model' => $device->model,
            'purchase_date' => $device->purchase_date->toDateString(),
            'warranty_months' => $device->warranty_months,
            'expires_at' => $expiresAt->toDateString(),
            'repair_count' => $device->repair_count,
            'max_free_repairs' => self::MAX_FREE_REPAIRS,
            'valid' => !$expired && !$limitReached,
            'invalid_reason' => match (true) {
                $expired => 'expired',
                $limitReached => 'repair_limit_reached',
                default => null
            }
        ];
    }
}
