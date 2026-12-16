<?php

namespace App\Enums;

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
            self::RESERVE => 'Giữ cho phiếu',
            self::RELEASE => 'Trả về kho',
            self::CONSUME => 'Đã dùng',
        };
    }
}
