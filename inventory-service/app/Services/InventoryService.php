<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Models\Part;
use App\Models\Reservation;
use App\Repositories\PartRepository;
use App\Repositories\ReservationRepository;
use App\Repositories\StockMovementRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryService
{
    /**
     * Thư mục (trên disk part_images) chứa ảnh linh kiện.
     */
    protected const IMAGE_DIR = 'parts';

    /**
     * Ảnh đổi hiếm khi đổi nội dung dưới cùng một URL (gateway gắn ?v=tên-file), nên cache được lâu.
     */
    protected const IMAGE_CACHE_SECONDS = 86400;

    /**
     * Ghi chú mặc định của dòng sổ khi nhập thêm mà không nhập ghi chú.
     */
    protected const DEFAULT_STOCK_IN_NOTE = 'Nhập kho';

    /**
     * Số dòng lịch sử xuất nhập kho trả về cho một linh kiện.
     */
    public const MOVEMENT_LIMIT = 50;

    /**
     * @param PartRepository $parts
     * @param ReservationRepository $reservations
     * @param StockMovementRepository $movements
     */
    public function __construct(
        protected PartRepository $parts,
        protected ReservationRepository $reservations,
        protected StockMovementRepository $movements
    ) {
    }

    /**
     * @param bool $lowStockOnly
     * @return Collection
     */
    public function listParts(bool $lowStockOnly = false): Collection
    {
        return $this->parts->all($lowStockOnly);
    }

    /**
     * Lịch sử xuất nhập kho của một linh kiện, mới nhất trước.
     *
     * @param int $id
     * @return Collection
     * @throws BusinessException
     */
    public function listMovements(int $id): Collection
    {
        return $this->movements->latestForPart($this->findPart($id)->id, self::MOVEMENT_LIMIT);
    }

    /**
     * @param int $id
     * @return Part
     * @throws BusinessException
     */
    public function findPart(int $id): Part
    {
        $part = $this->parts->findActive($id);
        if (!$part) {
            throw new BusinessException('Linh kiện không tồn tại.', 'part_not_found', 404);
        }

        return $part;
    }

    /**
     * Thêm linh kiện mới, tên đã có thì báo trùng (gửi lại không tạo bản thứ hai).
     *
     * @param array $data name, available và thông tin danh mục
     * @param UploadedFile|null $image Ảnh tải lên, null thì để trống (giao diện dùng ảnh mẫu)
     * @return Part
     * @throws BusinessException
     */
    public function createPart(array $data, ?UploadedFile $image = null): Part
    {
        $path = $image ? $this->storeImage($image) : null;

        try {
            return DB::transaction(function () use ($data, $path) {
                $part = $this->parts->create($data + ['image' => $path]);
                if ((int) $part->available > 0) {
                    $this->recordMovement($part->id, StockMovementType::INITIAL, (int) $part->available, null, 'Khởi tạo linh kiện');
                }

                return $part;
            });
        } catch (UniqueConstraintViolationException) {
            $this->deleteImage($path);
            throw $this->duplicateName();
        } catch (\Throwable $e) {
            $this->deleteImage($path);
            throw $e;
        }
    }

    /**
     * Sửa thông tin linh kiện, stock_delta (nếu có) cộng/trừ kho nguyên tử cùng giao dịch,
     * không ghi đè số tồn tuyệt đối để khỏi lệch với lượt giữ đang chạy.
     * Ảnh mới thay ảnh cũ, resetImage bỏ ảnh về trạng thái trống, không truyền gì thì giữ nguyên.
     *
     * @param int $id
     * @param array $data thông tin danh mục, có thể kèm stock_delta
     * @param UploadedFile|null $image
     * @param bool $resetImage
     * @return Part
     * @throws BusinessException
     */
    public function updatePart(int $id, array $data, ?UploadedFile $image = null, bool $resetImage = false): Part
    {
        $delta = (int) ($data['stock_delta'] ?? 0);
        unset($data['stock_delta']);
        $part = $this->findPart($id);
        $oldImage = $part->image;

        $newImage = $image ? $this->storeImage($image) : null;
        $imageChanged = $newImage !== null || $resetImage;
        if ($imageChanged) {
            $data['image'] = $newImage;
        }

        try {
            $updated = DB::transaction(function () use ($part, $data, $delta) {
                $part->update($data);
                if ($delta > 0) {
                    $this->parts->increment($part->id, $delta);
                    $this->recordMovement($part->id, StockMovementType::ADJUST_IN, $delta, null, 'Điều chỉnh thủ công');
                } elseif ($delta < 0) {
                    if (!$this->parts->decrementIfAvailable($part->id, -$delta)) {
                        throw new BusinessException('Không thể giảm quá số lượng còn trong kho.', 'out_of_stock', 409);
                    }
                    $this->recordMovement($part->id, StockMovementType::ADJUST_OUT, -$delta, null, 'Điều chỉnh thủ công');
                }

                return $part->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            $this->deleteImage($newImage);
            throw $this->duplicateName();
        } catch (\Throwable $e) {
            $this->deleteImage($newImage);
            throw $e;
        }

        // Chỉ xoá byte ảnh cũ sau khi đã ghi DB thành công, tránh mất ảnh khi giao dịch hỏng
        if ($imageChanged) {
            $this->deleteImage($oldImage);
        }

        return $updated;
    }

    /**
     * Nhập thêm hàng vào kho: cộng tồn nguyên tử và ghi sổ ADJUST_IN cùng giao dịch.
     *
     * @param int $id
     * @param int $quantity
     * @param string|null $note Ghi chú nhập hàng (nhà cung cấp, số phiếu nhập...), trống thì ghi "Nhập kho"
     * @return Part
     * @throws BusinessException
     */
    public function receiveStock(int $id, int $quantity, ?string $note = null): Part
    {
        $part = $this->findPart($id);

        return DB::transaction(function () use ($part, $quantity, $note) {
            $this->parts->increment($part->id, $quantity);
            $this->recordMovement($part->id, StockMovementType::ADJUST_IN, $quantity, null, $note ?: self::DEFAULT_STOCK_IN_NOTE);

            return $part->refresh();
        });
    }

    /**
     * Trả byte ảnh của linh kiện (phục vụ có kiểm soát qua X-Service-Key, không để file trong public/).
     *
     * @param int $id
     * @return StreamedResponse
     * @throws BusinessException
     */
    public function imageResponse(int $id): StreamedResponse
    {
        $path = $this->findPart($id)->image;
        $disk = Storage::disk(config('filesystems.part_images'));
        if (!$path || !$disk->exists($path)) {
            throw new BusinessException('Linh kiện chưa có ảnh.', 'image_not_found', 404);
        }

        return $disk->response($path, null, ['Cache-Control' => 'private, max-age='.self::IMAGE_CACHE_SECONDS]);
    }

    /**
     * Ẩn linh kiện khỏi danh mục (không xoá dòng), idempotent. Lượt giữ cũ vẫn trả/dùng được.
     *
     * @param int $id
     * @return Part
     * @throws BusinessException
     */
    public function deactivatePart(int $id): Part
    {
        $part = $this->findPart($id);
        $part->update(['is_active' => false]);

        return $part;
    }

    /**
     * Lưu ảnh với tên ngẫu nhiên (không dùng tên người dùng đặt).
     *
     * @param UploadedFile $image
     * @return string Đường dẫn trên disk part_images
     */
    protected function storeImage(UploadedFile $image): string
    {
        return $image->storeAs(self::IMAGE_DIR, Str::uuid().'.'.$image->extension(), config('filesystems.part_images'));
    }

    /**
     * @param string|null $path
     * @return void
     */
    protected function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk(config('filesystems.part_images'))->delete($path);
        }
    }

    /**
     * Ghi một dòng vào sổ xuất nhập kho, gọi trong cùng giao dịch với lệnh đổi kho để sổ và số tồn không lệch nhau.
     *
     * @param int $partId
     * @param StockMovementType $type
     * @param int $quantity
     * @param string|null $ref
     * @param string|null $note
     * @return void
     */
    protected function recordMovement(int $partId, StockMovementType $type, int $quantity, ?string $ref = null, ?string $note = null): void
    {
        $this->movements->create([
            'part_id' => $partId,
            'type' => $type->value,
            'quantity' => $quantity,
            'balance_after' => $this->parts->availableOf($partId),
            'ref' => $ref,
            'actor' => Context::get('actor'),
            'note' => $note
        ]);
    }

    /**
     * @return BusinessException
     */
    protected function duplicateName(): BusinessException
    {
        return new BusinessException('Tên linh kiện đã tồn tại.', 'part_exists', 409);
    }

    /**
     * Giữ linh kiện, idempotent theo ref (gửi lại trả lượt giữ cũ, không trừ kho lần nữa). Giá hiện tại được chốt vào lượt giữ.
     *
     * @param string $ref
     * @param int $partId
     * @param int $qty
     * @return Reservation
     * @throws BusinessException
     */
    public function reserve(string $ref, int $partId, int $qty): Reservation
    {
        $existing = $this->reservations->findByRef($ref);
        if ($existing) {
            return $existing;
        }
        $part = $this->parts->findActive($partId);
        if (!$part) {
            throw new BusinessException('Linh kiện không tồn tại.', 'part_not_found', 404);
        }

        try {
            return DB::transaction(function () use ($ref, $partId, $qty, $part) {
                if (!$this->parts->decrementIfAvailable($partId, $qty)) {
                    throw new BusinessException('Không đủ linh kiện trong kho.', 'out_of_stock', 409);
                }

                $this->recordMovement($partId, StockMovementType::RESERVE, $qty, $ref);

                return $this->reservations->create([
                    'ref' => $ref,
                    'part_id' => $partId,
                    'qty' => $qty,
                    'unit_price' => $part->price,
                    'status' => ReservationStatus::RESERVED->value,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Cùng ref chạy song song: bản kia đã giữ xong, transaction này đã rollback phần trừ kho
            return $this->reservations->findByRef($ref);
        }
    }

    /**
     * Trả linh kiện về kho, idempotent (đã trả rồi thì trả lại kết quả cũ).
     *
     * @param string $ref
     * @return Reservation
     * @throws BusinessException
     */
    public function release(string $ref): Reservation
    {
        return DB::transaction(function () use ($ref) {
            $reservation = $this->reservations->findByRefForUpdate($ref);
            if (!$reservation) {
                throw new BusinessException('Không tìm thấy lượt giữ linh kiện.', 'reservation_not_found', 404);
            }
            if ($reservation->status === ReservationStatus::RELEASED->value) {
                return $reservation;
            }
            if ($reservation->status === ReservationStatus::CONSUMED->value) {
                throw new BusinessException('Linh kiện đã sử dụng, không thể trả lại.', 'already_consumed', 409);
            }

            $this->parts->increment($reservation->part_id, $reservation->qty);
            $this->recordMovement($reservation->part_id, StockMovementType::RELEASE, $reservation->qty, $ref);
            $reservation->update(['status' => ReservationStatus::RELEASED->value]);

            return $reservation;
        });
    }

    /**
     * Xác nhận đã dùng linh kiện (RESERVED → CONSUMED), idempotent, không cho dùng lượt đã trả.
     *
     * @param string $ref
     * @return Reservation
     * @throws BusinessException
     */
    public function consume(string $ref): Reservation
    {
        return DB::transaction(function () use ($ref) {
            $reservation = $this->reservations->findByRefForUpdate($ref);
            if (!$reservation) {
                throw new BusinessException('Không tìm thấy lượt giữ linh kiện.', 'reservation_not_found', 404);
            }
            if ($reservation->status === ReservationStatus::CONSUMED->value) {
                return $reservation;
            }
            if ($reservation->status === ReservationStatus::RELEASED->value) {
                throw new BusinessException('Linh kiện đã được trả lại kho, không thể sử dụng.', 'already_released', 409);
            }

            $this->recordMovement($reservation->part_id, StockMovementType::CONSUME, $reservation->qty, $ref);
            $reservation->update(['status' => ReservationStatus::CONSUMED->value]);

            return $reservation;
        });
    }

    /**
     * Tra cứu lượt giữ linh kiện (dùng khi gọi reserve bị timeout, chưa rõ kết quả).
     *
     * @param string $ref
     * @return Reservation
     * @throws BusinessException
     */
    public function find(string $ref): Reservation
    {
        $reservation = $this->reservations->findByRef($ref);
        if (!$reservation) {
            throw new BusinessException('Không tìm thấy lượt giữ linh kiện.', 'reservation_not_found', 404);
        }

        return $reservation;
    }
}
