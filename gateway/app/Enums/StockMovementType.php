<?php

namespace App\Enums;

/**
 * Loại biến động kho (khớp StockMovementType của Inventory).
 */
enum StockMovementType: string
{
    case INITIAL = 'INITIAL';
    case ADJUST_IN = 'ADJUST_IN';
    case ADJUST_OUT = 'ADJUST_OUT';
    case RESERVE = 'RESERVE';
    case RELEASE = 'RELEASE';
    case CONSUME = 'CONSUME';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::INITIAL => 'Nhập ban đầu',
            self::ADJUST_IN => 'Nhập thêm',
            self::ADJUST_OUT => 'Xuất bớt',
            self::RESERVE => 'Giữ cho phiếu bảo hành',
            self::RELEASE => 'Trả về kho',
            self::CONSUME => 'Đã dùng',
        };
    }

    /**
     * Tác động lên số tồn: +1 làm tăng, -1 làm giảm, 0 không đổi (đã dùng: kho đã trừ từ lúc giữ).
     *
     * @return int
     */
    public function direction(): int
    {
        return match ($this) {
            self::INITIAL, self::ADJUST_IN, self::RELEASE => 1,
            self::ADJUST_OUT, self::RESERVE => -1,
            self::CONSUME => 0,
        };
    }
}
