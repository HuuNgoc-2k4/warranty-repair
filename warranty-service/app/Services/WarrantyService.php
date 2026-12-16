<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Device;
use App\Repositories\DeviceRepository;
use App\Repositories\WarrantyRepairRepository;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WarrantyService
{
    /**
     * Số lần sửa miễn phí mặc định khi đăng ký thiết bị không nêu giới hạn riêng (gateway cho đặt từng thiết bị).
     */
    public const DEFAULT_MAX_FREE_REPAIRS = 3;

    /**
     * Thư mục (trên disk device_images) chứa ảnh thiết bị.
     */
    protected const IMAGE_DIR = 'devices';

    protected const IMAGE_CACHE_SECONDS = 86400;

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
     * Đăng ký thiết bị mới, serial đang dùng thì báo trùng (và xoá ảnh vừa lưu).
     * Serial từng bị xoá (ẩn) thì đăng ký lại sẽ khôi phục thiết bị đó với thông tin mới, giữ nguyên số lần đã sửa.
     *
     * @param array $data serial, model, purchase_date, warranty_months, max_free_repairs (tuỳ chọn)
     * @param UploadedFile|null $image Ảnh tải lên, null thì để trống
     * @return array
     * @throws BusinessException
     */
    public function register(array $data, ?UploadedFile $image = null): array
    {
        $path = $image ? $this->storeImage($image) : null;
        try {
            $hidden = $this->devices->findBySerial($data['serial']);
            if ($hidden && !$hidden->is_active) {
                $oldImage = $hidden->image;
                $hidden->update($this->withoutNulls($data) + ['image' => $path, 'is_active' => true]);
                $this->deleteImage($oldImage);

                return $this->describe($hidden->refresh());
            }

            return $this->describe($this->devices->create($this->withoutNulls($data) + ['image' => $path]));
        } catch (UniqueConstraintViolationException) {
            $this->deleteImage($path);
            throw new BusinessException('Serial đã được đăng ký.', 'device_exists', 409);
        } catch (\Throwable $e) {
            $this->deleteImage($path);
            throw $e;
        }
    }

    /**
     * Phục vụ ảnh thiết bị.
     *
     * @param string $serial
     * @return StreamedResponse
     * @throws BusinessException
     */
    public function imageResponse(string $serial): StreamedResponse
    {
        $path = $this->findDevice($serial)->image;
        $disk = Storage::disk(config('filesystems.device_images'));
        if (!$path || !$disk->exists($path)) {
            throw new BusinessException('Thiết bị chưa có ảnh.', 'image_not_found', 404);
        }

        return $disk->response($path, null, ['Cache-Control' => 'private, max-age='.self::IMAGE_CACHE_SECONDS]);
    }

    /**
     * Sửa thông tin thiết bị (không đổi serial và không sửa số lần đã sửa, số đó chỉ tăng qua recordRepair).
     * Ảnh mới thay ảnh cũ, resetImage bỏ ảnh, không truyền gì thì giữ nguyên.
     *
     * @param string $serial
     * @param array $data model, purchase_date, warranty_months, max_free_repairs
     * @param UploadedFile|null $image
     * @param bool $resetImage
     * @return array
     * @throws BusinessException
     */
    public function update(string $serial, array $data, ?UploadedFile $image = null, bool $resetImage = false): array
    {
        $device = $this->findDevice($serial);
        $oldImage = $device->image;
        $newImage = $image ? $this->storeImage($image) : null;
        $imageChanged = $newImage !== null || $resetImage;

        $fields = $this->withoutNulls($data);
        if ($imageChanged) {
            $fields['image'] = $newImage;
        }
        try {
            $device->update($fields);
        } catch (\Throwable $e) {
            $this->deleteImage($newImage);
            throw $e;
        }
        if ($imageChanged) {
            $this->deleteImage($oldImage);
        }

        return $this->describe($device->refresh());
    }

    /**
     * Xoá thiết bị khỏi danh sách (ẩn, không xoá dòng), idempotent. Phiếu đang sửa vẫn ghi nhận được lượt sửa.
     *
     * @param string $serial
     * @return array
     * @throws BusinessException
     */
    public function deactivate(string $serial): array
    {
        $device = $this->findAnyDevice($serial);
        $device->update(['is_active' => false]);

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
        $device = $this->findAnyDevice($serial);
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
     * Thiết bị đang dùng, đã xoá (ẩn) thì coi như không có.
     *
     * @param string $serial
     * @return Device
     * @throws BusinessException
     */
    protected function findDevice(string $serial): Device
    {
        $device = $this->findAnyDevice($serial);
        if (!$device->is_active) {
            throw new BusinessException('Không tìm thấy thiết bị theo serial.', 'device_not_found', 404);
        }

        return $device;
    }

    /**
     * Thiết bị kể cả đã ẩn.
     *
     * @param string $serial
     * @return Device
     * @throws BusinessException
     */
    protected function findAnyDevice(string $serial): Device
    {
        $device = $this->devices->findBySerial($serial);
        if (!$device) {
            throw new BusinessException('Không tìm thấy thiết bị theo serial.', 'device_not_found', 404);
        }

        return $device;
    }

    /**
     * Bỏ field null (form để trống gửi null) để cột dùng giá trị mặc định của DB thay vì bị ghi đè bằng null.
     *
     * @param array $data
     * @return array
     */
    protected function withoutNulls(array $data): array
    {
        return array_filter($data, fn ($value) => $value !== null);
    }

    /**
     * Lưu ảnh với tên ngẫu nhiên (không dùng tên người dùng đặt).
     *
     * @param UploadedFile $image
     * @return string Đường dẫn trên disk device_images
     */
    protected function storeImage(UploadedFile $image): string
    {
        return $image->storeAs(self::IMAGE_DIR, Str::uuid().'.'.$image->extension(), config('filesystems.device_images'));
    }

    /**
     * @param string|null $path
     * @return void
     */
    protected function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk(config('filesystems.device_images'))->delete($path);
        }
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
        $limitReached = $device->repair_count >= $device->max_free_repairs;

        return [
            'serial' => $device->serial,
            'model' => $device->model,
            'purchase_date' => $device->purchase_date->toDateString(),
            'warranty_months' => $device->warranty_months,
            'expires_at' => $expiresAt->toDateString(),
            'repair_count' => $device->repair_count,
            'image' => $device->image,
            'max_free_repairs' => $device->max_free_repairs,
            'valid' => !$expired && !$limitReached,
            'invalid_reason' => match (true) {
                $expired => 'expired',
                $limitReached => 'repair_limit_reached',
                default => null
            }
        ];
    }
}
