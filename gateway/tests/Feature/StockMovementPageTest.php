<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StockMovementPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    protected function part(array $override = []): array
    {
        return $override + ['id' => 3, 'name' => 'Pin', 'type' => 'POWER', 'brand' => 'Panasonic', 'price' => 450000, 'available' => 2, 'low_stock_threshold' => 5, 'is_low_stock' => true, 'image' => null, 'description' => null];
    }

    /**
     * Trang lịch sử hiện loại, dấu +/−, số tồn sau và liên kết sang phiếu, mọi vai trò đều xem được.
     */
    public function test_movements_page_lists_history(): void
    {
        Http::fake([
            'inventory.test/parts/3/movements' => Http::response(['data' => [
                ['type' => 'RESERVE', 'quantity' => 1, 'balance_after' => 2, 'ref' => 'T7', 'actor' => 'staff@gmail.com', 'note' => null, 'created_at' => '2026-12-16T01:00:00Z'],
                ['type' => 'ADJUST_IN', 'quantity' => 5, 'balance_after' => 3, 'ref' => null, 'actor' => 'admin@gmail.com', 'note' => 'Điều chỉnh thủ công', 'created_at' => '2026-12-15T01:00:00Z']
            ]]),
            'inventory.test/parts/3' => Http::response(['data' => $this->part()])
        ]);

        $this->actingAs($this->makeUser('TECHNICIAN'))->get('/inventory/3/movements')
            ->assertOk()
            ->assertSee('Giữ cho phiếu')
            ->assertSee('−1', false)
            ->assertSee('+5', false)
            ->assertSee('/tickets/7', false)
            ->assertSee('Điều chỉnh thủ công')
            ->assertSee('admin@gmail.com');
    }

    /**
     * Drawer có phần tóm tắt linh kiện (tên, tồn, trạng thái) và nút Nhập thêm cho người quản lý kho.
     */
    public function test_movements_drawer_shows_summary_and_stock_in_button(): void
    {
        Http::fake([
            'inventory.test/parts/3/movements' => Http::response(['data' => [
                ['type' => 'ADJUST_IN', 'quantity' => 5, 'balance_after' => 7, 'ref' => null, 'actor' => 'admin@gmail.com', 'note' => 'Lô NCC A', 'created_at' => '2026-12-15T01:00:00Z']
            ]]),
            'inventory.test/parts/3' => Http::response(['data' => $this->part()])
        ]);

        $this->actingAs($this->makeUser('ADMIN'))->get('/inventory/3/movements')
            ->assertOk()
            ->assertSee('Pin')
            ->assertSee('Còn trong kho')
            ->assertSee('Sắp hết')
            ->assertSee('data-stock-in', false)
            ->assertSee('Lô NCC A');
    }

    /**
     * Ba thẻ thống kê là nút lọc, mỗi dòng gắn trạng thái để lọc phía trình duyệt.
     */
    public function test_inventory_page_has_status_filter_cards(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['data' => [
            $this->part(),
            $this->part(['id' => 4, 'name' => 'Sạc', 'available' => 30, 'is_low_stock' => false]),
            $this->part(['id' => 5, 'name' => 'Camera', 'available' => 0])
        ]])]);

        $this->actingAs($this->makeUser())->get('/inventory')
            ->assertOk()
            ->assertSee('data-status-filter="low"', false)
            ->assertSee('data-status-filter="out"', false)
            ->assertSee('data-status="low"', false)
            ->assertSee('data-status="ok"', false)
            ->assertSee('data-status="out"', false)
            ->assertDontSee('Loại linh kiện');
    }

    /**
     * Linh kiện không có thì drawer hiện thông báo lỗi thay vì chuyển trang.
     */
    public function test_movements_shows_error_when_part_missing(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['message' => 'Linh kiện không tồn tại.', 'error_code' => 'part_not_found'], 404)]);

        $this->actingAs($this->makeUser())->get('/inventory/3/movements')->assertOk()->assertSee('Linh kiện không tồn tại.')->assertDontSee('<html', false);
    }

    /**
     * Trang kho đánh dấu "Sắp hết" cho linh kiện còn ít và link sang lịch sử.
     */
    public function test_inventory_page_shows_low_stock_badge(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['data' => [$this->part(), $this->part(['id' => 4, 'name' => 'Sạc', 'available' => 30, 'is_low_stock' => false])]])]);

        $this->actingAs($this->makeUser())->get('/inventory')
            ->assertOk()
            ->assertSee('Sắp hết · còn 2')
            ->assertSee('Còn 30')
            ->assertSee('/inventory/3/movements', false);
    }

    /**
     * Gateway gửi email người đăng nhập qua X-User để dịch vụ ghi sổ kho.
     */
    public function test_gateway_sends_actor_header(): void
    {
        Http::fake(['inventory.test/*' => Http::response(['data' => []])]);

        $this->actingAs($this->makeUser('ADMIN'))->get('/inventory')->assertOk();

        Http::assertSent(fn (Request $request) => $request->hasHeader('X-User', 'admin@gmail.com'));
    }
}
