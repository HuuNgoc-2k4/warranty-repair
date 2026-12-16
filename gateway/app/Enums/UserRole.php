<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'ADMIN';
    case STAFF = 'STAFF';
    case TECHNICIAN = 'TECHNICIAN';

    public const ABILITY_CREATE_TICKET = 'tickets.create';

    public const ABILITY_CANCEL_TICKET = 'tickets.cancel';

    public const ABILITY_CHANGE_STATUS = 'tickets.status';

    public const ABILITY_RECONCILE = 'tickets.reconcile';

    public const ABILITY_MANAGE_INVENTORY = 'inventory.manage';

    public const ABILITY_ASSIGN_TECHNICIAN = 'tickets.assign';

    public const ABILITY_QUOTE = 'tickets.quote';

    public const ABILITY_REGISTER_DEVICE = 'devices.register';

    public const ABILITY_MANAGE_DEVICE = 'devices.manage';

    /**
     * Xem phiếu và xem kho chỉ cần đăng nhập nên không nằm trong danh sách quyền này.
     *
     * @return array<int, string>
     */
    public static function abilities(): array
    {
        return [
            self::ABILITY_CREATE_TICKET,
            self::ABILITY_CANCEL_TICKET,
            self::ABILITY_CHANGE_STATUS,
            self::ABILITY_RECONCILE,
            self::ABILITY_MANAGE_INVENTORY,
            self::ABILITY_ASSIGN_TECHNICIAN,
            self::ABILITY_QUOTE,
            self::ABILITY_REGISTER_DEVICE,
            self::ABILITY_MANAGE_DEVICE
        ];
    }

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Quản trị',
            self::STAFF => 'Tiếp nhận',
            self::TECHNICIAN => 'Kỹ thuật'
        };
    }

    /**
     * @param string $ability
     * @return bool
     */
    public function allows(string $ability): bool
    {
        return match ($this) {
            self::ADMIN => true,
            self::STAFF => in_array($ability, [self::ABILITY_CREATE_TICKET, self::ABILITY_CANCEL_TICKET, self::ABILITY_ASSIGN_TECHNICIAN, self::ABILITY_REGISTER_DEVICE, self::ABILITY_MANAGE_DEVICE], true),
            self::TECHNICIAN => in_array($ability, [self::ABILITY_CHANGE_STATUS, self::ABILITY_QUOTE], true)
        };
    }
}
