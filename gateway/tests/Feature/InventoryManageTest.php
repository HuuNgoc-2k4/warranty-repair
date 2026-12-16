<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InventoryManageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    protected function partData(array $override = []): array
    {
        return $override + ['id' => 3, 'name' => 'RAM 16GB', 'type' => 'STORAGE', 'brand' => 'Kingston', 'price' => 1500000, 'image' => 'ram.svg', 'description' => 'DDR4', 'available' => 7];
    }

    /**
     * Chỉ quản trị thấy nút và vào được trang thêm/sửa/xoá; nhân viên khác bị 403.
     */
    public function test_only_admin_can_manage(): void
    {
        Http::fake([
            'inventory.test/parts/3' => Http::response(['data' => $this->partData()]),
            'inventory.test/parts' => Http::response(['data' => [$this->partData()]])
        ]);

        $this->actingAs($this->makeUser('ADMIN'))->get('/inventory')->assertSee('Thêm linh kiện')->assertSee('Xoá');
        $this->get('/inventory/create')->assertOk();
        $this->get('/inventory/3/edit')->assertOk()->assertSee('hiện còn 7');
        auth()->logout();
        \App\Models\User::query()->delete();

        foreach (['STAFF', 'TECHNICIAN'] as $role) {
            $this->actingAs($this->makeUser($role))->get('/inventory')->assertOk()->assertDontSee('Thêm linh kiện');
            $this->get('/inventory/create')->assertForbidden();
            $this->post('/inventory', [])->assertForbidden();
            $this->put('/inventory/3', [])->assertForbidden();
            $this->delete('/inventory/3')->assertForbidden();
            auth()->logout();
            \App\Models\User::query()->delete();
        }
    }

    /**
     * Thêm linh kiện: chuyển field sang Inventory rồi về trang kho.
     */
    public function test_store_part(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['data' => $this->partData()], 201)]);

        $this->actingAs($this->makeUser('ADMIN'))->post('/inventory', [
            'name' => 'RAM 16GB', 'brand' => 'Kingston', 'type' => 'STORAGE', 'price' => '1500000', 'description' => '', 'available' => '7'
        ])->assertRedirect(route('inventory.index'))->assertSessionHas('success');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/parts')
            && $request['name'] === 'RAM 16GB' && $request['type'] === 'STORAGE' && $request['price'] === '1500000'
            && !isset($request->data()['image']));
    }

    /**
     * Dữ liệu sai bị chặn ngay ở gateway, không gọi Inventory.
     */
    public function test_store_validates_input(): void
    {
        Http::fake();

        $this->actingAs($this->makeUser('ADMIN'))->post('/inventory', [
            'price' => '-5', 'type' => 'Bộ nhớ', 'image' => UploadedFile::fake()->create('virus.svg', 10, 'image/svg+xml'), 'available' => 'abc'
        ])->assertSessionHasErrors(['name', 'type', 'price', 'image', 'available']);
        Http::assertNothingSent();
    }

    /**
     * Inventory báo trùng tên thì giữ lại dữ liệu đã nhập kèm thông báo lỗi.
     */
    public function test_store_shows_inventory_error(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['message' => 'Tên linh kiện đã tồn tại.', 'error_code' => 'part_exists'], 409)]);

        $this->actingAs($this->makeUser('ADMIN'))->from('/inventory/create')
            ->post('/inventory', ['name' => 'Pin', 'type' => 'POWER', 'price' => '1', 'available' => '1'])
            ->assertRedirect('/inventory/create')->assertSessionHas('error', 'Tên linh kiện đã tồn tại.')->assertSessionHasInput('name', 'Pin');
    }

    /**
     * Sửa linh kiện gửi PUT kèm stock_delta.
     */
    public function test_update_part(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['data' => $this->partData()])]);

        $this->actingAs($this->makeUser('ADMIN'))->put('/inventory/3', ['name' => 'RAM 16GB', 'type' => 'STORAGE', 'price' => '1400000', 'stock_delta' => '-2'])
            ->assertRedirect(route('inventory.index'))->assertSessionHas('success');

        Http::assertSent(fn ($request) => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/parts/3') && $request['stock_delta'] === '-2'
            && !isset($request->data()['image'])); // không chọn ảnh thì giữ ảnh cũ, không gửi field image
    }

    /**
     * Nhập thêm: validate ở gateway, gửi quantity và note sang Inventory rồi quay lại trang kho mở drawer của linh kiện.
     */
    public function test_stock_in_part(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['data' => $this->partData(['available' => 17])])]);

        $this->actingAs($this->makeUser('ADMIN'))->post('/inventory/3/stock-in', ['quantity' => '10', 'note' => 'Lô NCC A'])
            ->assertRedirect(route('inventory.index', ['part' => 3]))
            ->assertSessionHas('success', 'Đã nhập thêm 10 RAM 16GB, còn 17.');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/parts/3/stock-in')
            && $request['quantity'] === 10 && $request['note'] === 'Lô NCC A');
    }

    /**
     * Số lượng nhập thêm sai bị chặn ngay ở gateway, lỗi từ Inventory hiện thành thông báo, không gửi khi không hợp lệ.
     */
    public function test_stock_in_validates_and_shows_inventory_error(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['message' => 'Linh kiện không tồn tại.', 'error_code' => 'part_not_found'], 404)]);
        $this->actingAs($this->makeUser('ADMIN'));

        foreach (['', '0', '-1', 'abc', '100001'] as $quantity) {
            $this->post('/inventory/3/stock-in', ['quantity' => $quantity])->assertSessionHasErrors('quantity');
        }
        Http::assertNothingSent();

        $this->post('/inventory/3/stock-in', ['quantity' => '2'])->assertRedirect(route('inventory.index', ['part' => 3]))
            ->assertSessionHas('error', 'Linh kiện không tồn tại.');
    }

    /**
     * Chỉ người có quyền quản lý kho mới nhập thêm, và nút Nhập thêm chỉ hiện cho họ.
     */
    public function test_stock_in_requires_manage_permission(): void
    {
        Http::fake([
            'inventory.test/parts/3/movements' => Http::response(['data' => []]),
            'inventory.test/parts/3' => Http::response(['data' => $this->partData()]),
            'inventory.test/parts' => Http::response(['data' => [$this->partData()]])
        ]);

        $this->actingAs($this->makeUser('STAFF'))->post('/inventory/3/stock-in', ['quantity' => '2'])->assertForbidden();
        $this->get('/inventory')->assertDontSee('stock-in-form', false);
        $this->get('/inventory/3/movements')->assertDontSee('data-stock-in', false);
    }

    /**
     * Ảnh tải lên được gửi sang Inventory dạng multipart, gateway không tự lưu file.
     */
    public function test_store_sends_uploaded_image_to_inventory(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['data' => $this->partData()], 201)]);

        $this->actingAs($this->makeUser('ADMIN'))->post('/inventory', [
            'name' => 'RAM 16GB', 'type' => 'STORAGE', 'price' => '1', 'available' => '1',
            'image' => UploadedFile::fake()->image('anh-cua-toi.jpg')
        ])->assertRedirect(route('inventory.index'));

        Http::assertSent(fn ($request) => $request->isMultipart()
            && collect($request->data())->contains(fn ($field) => $field['name'] === 'image' && $field['filename'] === 'anh-cua-toi.jpg')
            && collect($request->data())->contains(fn ($field) => $field['name'] === 'name' && $field['contents'] === 'RAM 16GB'));
        $this->assertSame([], glob(public_path('images/parts/uploads/*')) ?: []);
    }

    /**
     * Sửa kèm ảnh mới gửi POST + _method=PUT (multipart); "bỏ ảnh hiện tại" gửi reset_image=1.
     */
    public function test_update_with_image_or_reset(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['data' => $this->partData()])]);
        $this->actingAs($this->makeUser('ADMIN'));

        $this->put('/inventory/3', ['name' => 'RAM', 'type' => 'STORAGE', 'price' => '1', 'image' => UploadedFile::fake()->image('b.webp')])
            ->assertRedirect(route('inventory.index'));
        $this->put('/inventory/3', ['name' => 'RAM', 'type' => 'STORAGE', 'price' => '1', 'reset_image' => '1'])
            ->assertRedirect(route('inventory.index'));

        $sent = Http::recorded()->map(fn ($pair) => $pair[0])->values();
        $this->assertSame('POST', $sent[0]->method());
        $this->assertTrue($sent[0]->isMultipart());
        $this->assertTrue(collect($sent[0]->data())->contains(fn ($f) => $f['name'] === '_method' && $f['contents'] === 'PUT'));
        $this->assertSame('PUT', $sent[1]->method());
        $this->assertSame('1', $sent[1]['reset_image']);
    }

    /**
     * Ảnh linh kiện được chuyển tiếp từ Inventory (cần đăng nhập); chưa có ảnh thì 404.
     */
    public function test_image_proxy(): void
    {
        $this->get('/inventory/3/image')->assertRedirect('/login');

        Http::fake([
            'inventory.test/parts/3/image' => Http::response('PNGBYTES', 200, ['Content-Type' => 'image/png']),
            'inventory.test/parts/4/image' => Http::response(['message' => 'Linh kiện chưa có ảnh.', 'error_code' => 'image_not_found'], 404)
        ]);
        $this->actingAs($this->makeUser('STAFF'));

        $this->get('/inventory/3/image')->assertOk()->assertHeader('Content-Type', 'image/png')->assertSee('PNGBYTES');
        $this->get('/inventory/4/image')->assertNotFound();
    }

    /**
     * Không có ảnh thì dùng ảnh mẫu theo loại; có ảnh tải lên thì trỏ về route chuyển tiếp.
     */
    public function test_index_uses_sample_image_by_type_or_stored_image(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['data' => [
            $this->partData(['id' => 1, 'name' => 'A', 'image' => null, 'type' => 'DISPLAY']),
            $this->partData(['id' => 2, 'name' => 'B', 'image' => 'parts/x.jpg', 'type' => 'DISPLAY'])
        ]])]);

        $this->actingAs($this->makeUser('ADMIN'))->get('/inventory')
            ->assertSee('images/parts/screen.svg', false)
            ->assertSee('/inventory/2/image?v=x.jpg', false)
            ->assertSee('Màn hình');
    }

    /**
     * Xoá gọi DELETE sang Inventory.
     */
    public function test_destroy_part(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['data' => $this->partData()])]);

        $this->actingAs($this->makeUser('ADMIN'))->delete('/inventory/3')
            ->assertRedirect(route('inventory.index'))->assertSessionHas('success');

        Http::assertSent(fn ($request) => $request->method() === 'DELETE' && str_ends_with($request->url(), '/parts/3'));
    }
}
