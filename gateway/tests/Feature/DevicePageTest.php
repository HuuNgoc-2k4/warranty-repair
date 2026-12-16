<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DevicePageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    protected function devicePayload(array $override = []): array
    {
        return $override + ['serial' => 'SN-NEW-001', 'model' => 'Laptop Lenovo', 'purchase_date' => now()->subMonth()->toDateString(), 'warranty_months' => 12];
    }

    /**
     * Danh sách hiện số lần đã sửa và phân biệt hết hạn với hết lượt sửa miễn phí.
     */
    public function test_lists_devices_with_repair_count_and_reason(): void
    {
        Http::fake(['warranty.test/*' => Http::response(['data' => [
            ['serial' => 'SN-A', 'model' => 'Máy A', 'purchase_date' => '2026-06-01', 'expires_at' => '2027-06-01', 'repair_count' => 1, 'max_free_repairs' => 3, 'valid' => true, 'invalid_reason' => null],
            ['serial' => 'SN-B', 'model' => 'Máy B', 'purchase_date' => '2026-06-01', 'expires_at' => '2027-06-01', 'repair_count' => 3, 'max_free_repairs' => 3, 'valid' => false, 'invalid_reason' => 'repair_limit_reached'],
            ['serial' => 'SN-C', 'model' => 'Máy C', 'purchase_date' => '2020-01-01', 'expires_at' => '2021-01-01', 'repair_count' => 0, 'max_free_repairs' => 3, 'valid' => false, 'invalid_reason' => 'expired']
        ]])]);

        $this->actingAs($this->makeUser('TECHNICIAN'))->get('/devices')
            ->assertOk()->assertSee('1/3')->assertSee('Hết lượt sửa miễn phí')->assertSee('Hết hạn')->assertSee('Còn bảo hành')
            ->assertDontSee('Đăng ký thiết bị mới');
    }

    /**
     * Nhân viên tiếp nhận đăng ký được: dữ liệu chuyển đúng sang Warranty và quay lại danh sách.
     */
    public function test_staff_registers_device(): void
    {
        Http::fake(['warranty.test/*' => Http::response(['data' => ['serial' => 'SN-NEW-001']], 201)]);

        $this->actingAs($this->makeUser('STAFF'))->post('/devices', $this->devicePayload())
            ->assertRedirect('/devices')->assertSessionHas('success', 'Đã đăng ký thiết bị SN-NEW-001.');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && str_contains($request->url(), '/devices') && $request['serial'] === 'SN-NEW-001' && (int) $request['warranty_months'] === 12);
    }

    /**
     * Kỹ thuật viên bị 403; dữ liệu sai bị chặn trước khi gọi Warranty; lỗi 409 trùng serial hiện lại thông báo.
     */
    public function test_permission_validation_and_duplicate(): void
    {
        Http::fake(['warranty.test/*' => Http::response(['message' => 'Serial đã được đăng ký.', 'error_code' => 'device_exists'], 409)]);

        $this->actingAs($this->makeUser('TECHNICIAN'))->post('/devices', $this->devicePayload())->assertForbidden();
        auth()->logout();

        $this->actingAs($this->makeUser('STAFF'))->post('/devices', $this->devicePayload(['purchase_date' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('purchase_date');
        $this->post('/devices', $this->devicePayload(['serial' => 'a b']))->assertSessionHasErrors('serial');
        Http::assertNothingSent();

        $this->post('/devices', $this->devicePayload())->assertSessionHas('error', 'Serial đã được đăng ký.')->assertSessionHasInput('serial', 'SN-NEW-001');
    }
}
