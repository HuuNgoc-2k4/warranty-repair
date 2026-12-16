<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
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
        return $override + ['serial' => 'SN-NEW-001', 'model' => 'Laptop Lenovo', 'purchase_date' => now()->subMonth()->toDateString(), 'warranty_months' => 12, 'max_free_repairs' => 3];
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

        $this->actingAs($this->makeUser('STAFF'))->post('/devices', $this->devicePayload(['max_free_repairs' => 5]))
            ->assertRedirect('/devices')->assertSessionHas('success', 'Đã đăng ký thiết bị SN-NEW-001.');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && str_contains($request->url(), '/devices') && $request['serial'] === 'SN-NEW-001' && (int) $request['warranty_months'] === 12 && (int) $request['max_free_repairs'] === 5);
    }

    /**
     * Kỹ thuật viên bị 403, dữ liệu sai bị chặn trước khi gọi Warranty, lỗi 409 trùng serial hiện lại thông báo.
     */
    public function test_permission_validation_and_duplicate(): void
    {
        Http::fake(['warranty.test/*' => Http::response(['message' => 'Serial đã được đăng ký.', 'error_code' => 'device_exists'], 409)]);

        $this->actingAs($this->makeUser('TECHNICIAN'))->post('/devices', $this->devicePayload())->assertForbidden();
        auth()->logout();

        $this->actingAs($this->makeUser('STAFF'))->post('/devices', $this->devicePayload(['purchase_date' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('purchase_date');
        $this->post('/devices', $this->devicePayload(['max_free_repairs' => 0]))->assertSessionHasErrors('max_free_repairs');
        $this->post('/devices', $this->devicePayload(['serial' => 'a b']))->assertSessionHasErrors('serial');
        Http::assertNothingSent();

        $this->post('/devices', $this->devicePayload())->assertSessionHas('error', 'Serial đã được đăng ký.')->assertSessionHasInput('serial', 'SN-NEW-001');
    }

    /**
     * Ảnh thiết bị được gửi sang Warranty dạng multipart, ảnh sai định dạng bị chặn trước khi gọi.
     */
    public function test_register_with_image_sends_multipart_and_validates_image(): void
    {
        Http::fake(['warranty.test/*' => Http::response(['data' => ['serial' => 'SN-NEW-001']], 201)]);
        $staff = $this->makeUser('STAFF');

        $this->actingAs($staff)->post('/devices', $this->devicePayload(['image' => UploadedFile::fake()->image('may.jpg')]))->assertRedirect('/devices');
        Http::assertSent(fn (Request $request) => $request->isMultipart() && str_contains($request->body(), 'name="image"') && str_contains($request->body(), 'SN-NEW-001'));

        Http::fake();
        $this->actingAs($staff)->from('/devices')->post('/devices', $this->devicePayload(['image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]))
            ->assertRedirect('/devices')->assertSessionHasErrors('image');
        Http::assertNothingSent();
    }

    /**
     * Danh sách dùng ảnh thiết bị khi có, gateway phục vụ lại byte ảnh, chưa có ảnh thì 404.
     */
    public function test_lists_device_image_and_proxies_it(): void
    {
        Http::fake([
            'warranty.test/devices/SN-A/image' => Http::response('IMG-BYTES', 200, ['Content-Type' => 'image/jpeg']),
            'warranty.test/devices/SN-B/image' => Http::response(['message' => 'Thiết bị chưa có ảnh.', 'error_code' => 'image_not_found'], 404),
            'warranty.test/devices' => Http::response(['data' => [
                ['serial' => 'SN-A', 'model' => 'Máy A', 'purchase_date' => '2026-06-01', 'expires_at' => '2027-06-01', 'repair_count' => 0, 'max_free_repairs' => 3, 'valid' => true, 'invalid_reason' => null, 'image' => 'devices/abc.jpg']
            ]])
        ]);
        $user = $this->makeUser('TECHNICIAN');

        $this->actingAs($user)->get('/devices')->assertOk()->assertSee('/devices/SN-A/image?v=abc.jpg', false);
        $this->actingAs($user)->get('/devices/SN-A/image')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($user)->get('/devices/SN-B/image')->assertNotFound();
    }

    /**
     * Nút sửa/xóa và popup chỉ hiện với người có quyền quản lý thiết bị, kỹ thuật viên không thấy.
     */
    public function test_edit_and_delete_controls_follow_permission(): void
    {
        Http::fake(['warranty.test/*' => Http::response(['data' => [
            ['serial' => 'SN-A', 'model' => 'Máy A', 'purchase_date' => '2026-06-01', 'warranty_months' => 12, 'expires_at' => '2027-06-01', 'repair_count' => 0, 'max_free_repairs' => 3, 'valid' => true, 'invalid_reason' => null, 'image' => null]
        ]])]);

        $this->actingAs($this->makeUser('STAFF'))->get('/devices')->assertOk()->assertSee('Sửa Máy A')->assertSee('Xóa Máy A')->assertSee('id="device-form"', false);
        auth()->logout();

        $this->actingAs($this->makeUser('TECHNICIAN'))->get('/devices')->assertOk()->assertDontSee('Sửa Máy A')->assertDontSee('Xóa Máy A');
    }

    /**
     * Sửa thiết bị: không ảnh gửi PUT JSON, có ảnh gửi POST multipart kèm _method=PUT, dữ liệu sai bị chặn trước khi gọi Warranty.
     */
    public function test_update_device(): void
    {
        Http::fake(['warranty.test/*' => Http::response(['data' => ['serial' => 'SN-A']])]);
        $staff = $this->makeUser('STAFF');
        $edit = ['model' => 'Tên mới', 'purchase_date' => now()->subMonth()->toDateString(), 'warranty_months' => 24, 'max_free_repairs' => 5];

        $this->actingAs($staff)->put('/devices/SN-A', $edit)->assertRedirect('/devices')->assertSessionHas('success', 'Đã cập nhật thiết bị SN-A.');
        Http::assertSent(fn (Request $request) => $request->method() === 'PUT' && str_ends_with($request->url(), '/devices/SN-A') && $request['max_free_repairs'] === 5);

        $this->actingAs($staff)->put('/devices/SN-A', $edit + ['image' => UploadedFile::fake()->image('moi.jpg')])->assertRedirect('/devices');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request->isMultipart() && str_contains($request->body(), 'name="_method"') && str_contains($request->body(), 'name="image"'));

        Http::fake();
        $this->actingAs($staff)->from('/devices')->put('/devices/SN-A', ['max_free_repairs' => 0] + $edit)->assertSessionHasErrors('max_free_repairs');
        Http::assertNothingSent();
    }

    /**
     * Xóa thiết bị gọi DELETE sang Warranty, kỹ thuật viên bị 403, lỗi 404 hiện lại thông báo.
     */
    public function test_delete_device(): void
    {
        Http::fake(['warranty.test/*' => Http::sequence()
            ->push(['data' => ['serial' => 'SN-A']])
            ->push(['message' => 'Không tìm thấy thiết bị theo serial.', 'error_code' => 'device_not_found'], 404)]);

        $this->actingAs($this->makeUser('TECHNICIAN'))->delete('/devices/SN-A')->assertForbidden();
        auth()->logout();
        $this->actingAs($this->makeUser('STAFF'))->delete('/devices/SN-A')->assertRedirect('/devices')->assertSessionHas('success', 'Đã xóa thiết bị SN-A.');
        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && str_ends_with($request->url(), '/devices/SN-A'));

        $this->delete('/devices/NOPE')->assertSessionHas('error', 'Không tìm thấy thiết bị theo serial.');
    }
}
