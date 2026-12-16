<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\WarrantyRepair;
use App\Services\WarrantyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceRegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param array $override
     * @return array<string, mixed>
     */
    protected function payload(array $override = []): array
    {
        return $override + ['serial' => 'SN-NEW-001', 'model' => 'Laptop Lenovo', 'purchase_date' => now()->subMonths(2)->toDateString(), 'warranty_months' => 12];
    }

    /**
     * Đăng ký thiết bị trả 201 kèm tình trạng bảo hành; trùng serial 409; thiếu key bị từ chối.
     */
    public function test_registers_device_and_rejects_duplicate(): void
    {
        $this->postJson('/devices', $this->payload())->assertStatus(401);

        $this->postJson('/devices', $this->payload(), $this->serviceHeaders())
            ->assertCreated()
            ->assertJsonPath('data.serial', 'SN-NEW-001')
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.repair_count', 0)
            ->assertJsonPath('data.max_free_repairs', WarrantyService::MAX_FREE_REPAIRS);
        $this->postJson('/devices', $this->payload(), $this->serviceHeaders())->assertStatus(409)->assertJsonPath('error_code', 'device_exists');
        $this->assertSame(1, Device::query()->count());
    }

    /**
     * Dữ liệu sai bị từ chối: serial lạ ký tự, ngày mua tương lai, thời hạn ngoài khoảng.
     */
    public function test_validation(): void
    {
        foreach ([
            ['serial' => 'a b'],
            ['serial' => 'AB'],
            ['model' => ''],
            ['purchase_date' => now()->addDay()->toDateString()],
            ['purchase_date' => '16/12/2026'],
            ['warranty_months' => 0],
            ['warranty_months' => 121]
        ] as $override) {
            $this->postJson('/devices', $this->payload($override), $this->serviceHeaders())->assertStatus(422)->assertJsonPath('error_code', 'validation_failed');
        }
        $this->assertSame(0, Device::query()->count());
    }

    /**
     * Sửa thông tin đổi được model/ngày mua/thời hạn nhưng không đổi serial hay số lần đã sửa; serial lạ 404.
     */
    public function test_updates_device_without_touching_repair_count(): void
    {
        $this->makeDevice(['repair_count' => 2]);

        $this->putJson('/devices/SN-TEST-001', ['model' => 'Tên mới', 'purchase_date' => now()->subMonths(5)->toDateString(), 'warranty_months' => 24, 'serial' => 'HACK', 'repair_count' => 0], $this->serviceHeaders())
            ->assertOk()
            ->assertJsonPath('data.model', 'Tên mới')
            ->assertJsonPath('data.warranty_months', 24)
            ->assertJsonPath('data.serial', 'SN-TEST-001')
            ->assertJsonPath('data.repair_count', 2);
        $this->putJson('/devices/NOPE', ['model' => 'x', 'purchase_date' => now()->toDateString(), 'warranty_months' => 12], $this->serviceHeaders())->assertNotFound();
    }

    /**
     * Mỗi lần sửa ghi nhận đếm thêm một; gửi lại cùng ref không đếm lần hai; đủ 3 lần thì hết bảo hành dù còn hạn.
     */
    public function test_repair_count_is_idempotent_and_exhausts_warranty(): void
    {
        $this->makeDevice();
        $record = fn (string $ref) => $this->postJson('/warranty/SN-TEST-001/repairs', ['ref' => $ref], $this->serviceHeaders());

        $record('T1')->assertCreated()->assertJsonPath('data.repair_count', 1);
        $record('T1')->assertOk()->assertJsonPath('data.repair_count', 1);
        $record('T2')->assertCreated()->assertJsonPath('data.valid', true);
        $record('T3')->assertCreated()
            ->assertJsonPath('data.repair_count', 3)
            ->assertJsonPath('data.valid', false)
            ->assertJsonPath('data.invalid_reason', 'repair_limit_reached');

        $this->getJson('/warranty/SN-TEST-001', $this->serviceHeaders())->assertJsonPath('data.valid', false);
        $this->assertSame(3, WarrantyRepair::query()->count());
    }

    /**
     * Hết hạn được xét trước số lần sửa; serial lạ và ref sai bị từ chối.
     */
    public function test_expired_reason_wins_and_repair_validation(): void
    {
        $this->makeDevice(['purchase_date' => now()->subMonths(30)->toDateString(), 'warranty_months' => 12, 'repair_count' => 3]);

        $this->getJson('/warranty/SN-TEST-001', $this->serviceHeaders())->assertJsonPath('data.invalid_reason', 'expired');
        $this->postJson('/warranty/NOPE/repairs', ['ref' => 'T1'], $this->serviceHeaders())->assertNotFound();
        $this->postJson('/warranty/SN-TEST-001/repairs', ['ref' => 'bad ref'], $this->serviceHeaders())->assertStatus(422);
        $this->postJson('/warranty/SN-TEST-001/repairs', [], $this->serviceHeaders())->assertStatus(422);
    }
}
