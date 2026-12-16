<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\WarrantyRepair;
use App\Services\WarrantyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
     * Đăng ký thiết bị trả 201 kèm tình trạng bảo hành, trùng serial 409, thiếu key bị từ chối.
     */
    public function test_registers_device_and_rejects_duplicate(): void
    {
        $this->postJson('/devices', $this->payload())->assertStatus(401);

        $this->postJson('/devices', $this->payload(), $this->serviceHeaders())
            ->assertCreated()
            ->assertJsonPath('data.serial', 'SN-NEW-001')
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.repair_count', 0)
            ->assertJsonPath('data.max_free_repairs', WarrantyService::DEFAULT_MAX_FREE_REPAIRS);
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
            ['warranty_months' => 121],
            ['max_free_repairs' => 0],
            ['max_free_repairs' => 21],
            ['max_free_repairs' => 'abc']
        ] as $override) {
            $this->postJson('/devices', $this->payload($override), $this->serviceHeaders())->assertStatus(422)->assertJsonPath('error_code', 'validation_failed');
        }
        $this->assertSame(0, Device::query()->count());
    }

    /**
     * Sửa thông tin đổi được model/ngày mua/thời hạn nhưng không đổi serial hay số lần đã sửa, serial lạ 404.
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
     * Mỗi lần sửa ghi nhận đếm thêm một, gửi lại cùng ref không đếm lần hai, đủ 3 lần thì hết bảo hành dù còn hạn.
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
     * Hết hạn được xét trước số lần sửa, serial lạ và ref sai bị từ chối.
     */
    public function test_expired_reason_wins_and_repair_validation(): void
    {
        $this->makeDevice(['purchase_date' => now()->subMonths(30)->toDateString(), 'warranty_months' => 12, 'repair_count' => 3]);

        $this->getJson('/warranty/SN-TEST-001', $this->serviceHeaders())->assertJsonPath('data.invalid_reason', 'expired');
        $this->postJson('/warranty/NOPE/repairs', ['ref' => 'T1'], $this->serviceHeaders())->assertNotFound();
        $this->postJson('/warranty/SN-TEST-001/repairs', ['ref' => 'bad ref'], $this->serviceHeaders())->assertStatus(422);
        $this->postJson('/warranty/SN-TEST-001/repairs', [], $this->serviceHeaders())->assertStatus(422);
    }

    /**
     * Ảnh tải lên được lưu dưới tên ngẫu nhiên và phục vụ lại qua GET /devices/{serial}/image, không có ảnh thì 404.
     */
    public function test_stores_and_serves_device_image(): void
    {
        Storage::fake('local');
        $headers = $this->serviceHeaders() + ['Accept' => 'application/json'];

        $this->post('/devices', $this->payload(['image' => UploadedFile::fake()->image('anh-cua-toi.jpg')]), $headers)->assertCreated();
        $path = Device::query()->where('serial', 'SN-NEW-001')->firstOrFail()->image;
        $this->assertStringStartsWith('devices/', $path);
        $this->assertStringNotContainsString('anh-cua-toi', $path);
        Storage::disk('local')->assertExists($path);
        $this->get('/devices/SN-NEW-001/image', $this->serviceHeaders())->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get('/devices/SN-NEW-001/image')->assertStatus(401);

        $this->postJson('/devices', $this->payload(['serial' => 'SN-NEW-002']), $this->serviceHeaders())->assertCreated()->assertJsonPath('data.image', null);
        $this->getJson('/devices/SN-NEW-002/image', $this->serviceHeaders())->assertStatus(404)->assertJsonPath('error_code', 'image_not_found');
    }

    /**
     * File không phải ảnh bị từ chối, trùng serial thì ảnh vừa tải lên bị xoá.
     */
    public function test_rejects_bad_image_and_cleans_up_on_duplicate(): void
    {
        Storage::fake('local');
        $headers = $this->serviceHeaders() + ['Accept' => 'application/json'];

        $this->post('/devices', $this->payload(['image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]), $headers)->assertStatus(422);
        $this->assertSame(0, Device::query()->count());

        $this->post('/devices', $this->payload(), $headers)->assertCreated();
        $this->post('/devices', $this->payload(['image' => UploadedFile::fake()->image('b.png')]), $headers)->assertStatus(409);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * Số lần sửa miễn phí đặt riêng lúc đăng ký, để trống (hoặc không gửi) thì mặc định 3, hết lượt thì mất bảo hành.
     */
    public function test_custom_free_repair_limit(): void
    {
        $this->postJson('/devices', $this->payload(['serial' => 'SN-DEF']), $this->serviceHeaders())->assertCreated()->assertJsonPath('data.max_free_repairs', 3);
        $this->postJson('/devices', $this->payload(['serial' => 'SN-EMPTY', 'max_free_repairs' => null]), $this->serviceHeaders())->assertCreated()->assertJsonPath('data.max_free_repairs', 3);
        $this->postJson('/devices', $this->payload(['serial' => 'SN-ONE', 'max_free_repairs' => 1]), $this->serviceHeaders())->assertCreated()->assertJsonPath('data.max_free_repairs', 1);

        $this->postJson('/warranty/SN-ONE/repairs', ['ref' => 'T1'], $this->serviceHeaders())
            ->assertCreated()
            ->assertJsonPath('data.valid', false)
            ->assertJsonPath('data.invalid_reason', 'repair_limit_reached');
        $this->postJson('/warranty/SN-DEF/repairs', ['ref' => 'T2'], $this->serviceHeaders())->assertCreated()->assertJsonPath('data.valid', true);
    }

    /**
     * Sửa kèm ảnh: ảnh mới thay ảnh cũ (xoá file cũ), không gửi thì giữ nguyên, reset_image bỏ ảnh, đổi được giới hạn sửa miễn phí.
     */
    public function test_update_replaces_keeps_or_resets_image(): void
    {
        Storage::fake('local');
        $headers = $this->serviceHeaders() + ['Accept' => 'application/json'];
        $this->post('/devices', $this->payload(['image' => UploadedFile::fake()->image('a.jpg')]), $headers)->assertCreated();
        $first = Device::query()->firstOrFail()->image;

        $this->post('/devices/SN-NEW-001', $this->payload(['_method' => 'PUT', 'image' => UploadedFile::fake()->image('b.png'), 'max_free_repairs' => 5]), $headers)
            ->assertOk()->assertJsonPath('data.max_free_repairs', 5);
        $second = Device::query()->firstOrFail()->image;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);

        $this->putJson('/devices/SN-NEW-001', $this->payload(['model' => 'Tên mới']), $this->serviceHeaders())->assertOk();
        $this->assertSame($second, Device::query()->firstOrFail()->image);

        $this->putJson('/devices/SN-NEW-001', $this->payload(['reset_image' => true]), $this->serviceHeaders())->assertOk()->assertJsonPath('data.image', null);
        Storage::disk('local')->assertMissing($second);
    }

    /**
     * Xoá chỉ ẩn thiết bị: biến khỏi danh sách và tra cứu, vẫn ghi nhận được lượt sửa của phiếu đang chạy, xoá lại không lỗi.
     */
    public function test_delete_hides_device_but_keeps_row(): void
    {
        $this->makeDevice();

        $this->deleteJson('/devices/SN-TEST-001', [], $this->serviceHeaders())->assertOk();
        $this->deleteJson('/devices/SN-TEST-001', [], $this->serviceHeaders())->assertOk();
        $this->deleteJson('/devices/NOPE', [], $this->serviceHeaders())->assertNotFound();
        $this->assertSame(1, Device::query()->count());

        $this->getJson('/devices', $this->serviceHeaders())->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/warranty/SN-TEST-001', $this->serviceHeaders())->assertNotFound();
        $this->putJson('/devices/SN-TEST-001', $this->payload(), $this->serviceHeaders())->assertNotFound();
        $this->postJson('/warranty/SN-TEST-001/repairs', ['ref' => 'T1'], $this->serviceHeaders())->assertCreated()->assertJsonPath('data.repair_count', 1);
    }

    /**
     * Đăng ký lại serial đã xoá thì khôi phục thiết bị với thông tin mới và giữ số lần đã sửa, serial đang dùng vẫn báo trùng.
     */
    public function test_register_restores_deleted_device(): void
    {
        $this->makeDevice(['repair_count' => 2]);
        $this->deleteJson('/devices/SN-TEST-001', [], $this->serviceHeaders())->assertOk();

        $this->postJson('/devices', $this->payload(['serial' => 'SN-TEST-001', 'model' => 'Máy đăng ký lại']), $this->serviceHeaders())
            ->assertCreated()->assertJsonPath('data.model', 'Máy đăng ký lại')->assertJsonPath('data.repair_count', 2);
        $this->assertSame(1, Device::query()->count());
        $this->getJson('/devices', $this->serviceHeaders())->assertJsonCount(1, 'data');
        $this->postJson('/devices', $this->payload(['serial' => 'SN-TEST-001']), $this->serviceHeaders())->assertStatus(409);
    }
}
