<?php

namespace Tests;

use Illuminate\Support\Facades\Http;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected const TECHNICIAN_ID = 99;

    /**
     * @param string $role ADMIN | STAFF | TECHNICIAN
     * @return User
     */
    protected function makeUser(string $role = 'STAFF'): User
    {
        return User::query()->create([
            'name' => 'Người dùng '.$role,
            'email' => strtolower($role).'@gmail.com',
            'password' => 'password',
            'role' => $role
        ]);
    }

    /**
     * Kỹ thuật viên có id cố định 99, trùng technician_id mặc định của formData() để test tạo phiếu.
     *
     * @return User
     */
    protected function makeTechnician(): User
    {
        $user = new User(['name' => 'KTV An', 'email' => 'ktv-an@gmail.com', 'password' => 'password', 'role' => 'TECHNICIAN']);
        $user->forceFill(['id' => self::TECHNICIAN_ID])->save();

        return $user;
    }

    /**
     * Phản hồi Repair giả luôn giao phiếu cho người đang đăng nhập (để test thao tác của kỹ thuật viên).
     *
     * @param array $overrides
     * @return \Closure
     */
    protected function ticketAssignedToMe(array $overrides = []): \Closure
    {
        return fn () => Http::response(['data' => $this->ticketData(['technician_id' => auth()->id()] + $overrides)]);
    }

    /**
     * @param array $overrides
     * @return array
     */
    protected function ticketData(array $overrides = []): array
    {
        return $overrides + [
            'id' => 7,
            'serial' => 'SN-OK',
            'customer' => 'Nguyễn Văn A',
            'phone' => '0901234567',
            'issue' => 'Màn hình sọc',
            'in_warranty' => true,
            'status' => 'RECEIVED',
            'part_id' => 1,
            'qty' => 1,
            'unit_price' => 450000,
            'labor_fee' => 100000,
            'total_fee' => 0,
            'technician_id' => null,
            'technician_name' => null,
            'failure_reason' => null,
            'events' => [['to_status' => 'RECEIVED', 'note' => 'Đã giữ linh kiện', 'created_at' => '2026-11-26T01:00:00Z']]
        ];
    }

    /**
     * @param array $overrides
     * @return array
     */
    protected function formData(array $overrides = []): array
    {
        return $overrides + [
            'idempotency_key' => 'key-123',
            'serial' => 'SN-OK',
            'customer' => 'Nguyễn Văn A',
            'phone' => '0901234567',
            'issue' => 'Màn hình sọc',
            'part_id' => 1,
            'qty' => 1,
            'technician_id' => self::TECHNICIAN_ID
        ];
    }
}
