<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    protected function stats(): array
    {
        return [
            'total' => 9,
            'created_today' => 2,
            'in_warranty' => 6,
            'out_of_warranty' => 3,
            'by_status' => ['PENDING' => 0, 'RECEIVED' => 4, 'REPAIRING' => 1, 'DONE' => 0, 'RETURNED' => 3, 'CANCELLED' => 1, 'FAILED' => 0],
            'top_parts' => [['part_id' => 2, 'qty' => 7], ['part_id' => 9, 'qty' => 1]]
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function parts(): array
    {
        return [
            ['id' => 1, 'name' => 'Màn hình', 'available' => 10, 'is_low_stock' => false],
            ['id' => 2, 'name' => 'Pin', 'available' => 2, 'is_low_stock' => true],
            ['id' => 4, 'name' => 'Camera', 'available' => 0, 'is_low_stock' => true]
        ];
    }

    /**
     * @param array $overrides Ghi đè phản hồi từng dịch vụ (Closure/Response/ngoại lệ)
     * @return void
     */
    protected function fakeServices(array $overrides = []): void
    {
        Http::fake($overrides + [
            'repair.test/stats' => Http::response(['data' => $this->stats()]),
            'warranty.test/devices' => Http::response(['data' => [['valid' => true], ['valid' => false], ['valid' => true]]]),
            'inventory.test/parts' => Http::response(['data' => $this->parts()])
        ]);
    }

    /**
     * Dashboard ghép số liệu của cả ba dịch vụ và đặt tên cho linh kiện dùng nhiều từ Inventory.
     */
    public function test_dashboard_composes_all_services(): void
    {
        $this->fakeServices();

        $this->actingAs($this->makeUser('TECHNICIAN'))->get('/dashboard')
            ->assertOk()
            ->assertSee('Tổng số phiếu')
            ->assertSeeInOrder(['Đã tiếp nhận', '4'])
            ->assertSee('2')
            ->assertSee('thiết bị còn hạn bảo hành')
            ->assertSee('Còn 2')
            ->assertSee('Hết hàng')
            ->assertSeeInOrder(['Pin', '7'])
            ->assertSee('#9');
    }

    /**
     * Repair chết thì chỉ hai ô phụ thuộc Repair báo lỗi, các ô còn lại vẫn hiện.
     */
    public function test_dashboard_survives_repair_down(): void
    {
        $this->fakeServices(['repair.test/stats' => fn () => throw new ConnectionException('down')]);

        $this->actingAs($this->makeUser())->get('/dashboard')
            ->assertOk()
            ->assertSee('Không lấy được dữ liệu', false)
            ->assertSee('thiết bị còn hạn bảo hành')
            ->assertSee('Camera')
            ->assertDontSee('Tổng số phiếu');
    }

    /**
     * Inventory chết thì ô tồn kho báo lỗi nhưng phiếu và bảo hành vẫn hiện, linh kiện dùng nhiều rơi về #id.
     */
    public function test_dashboard_survives_inventory_down(): void
    {
        $this->fakeServices(['inventory.test/parts' => Http::response(['message' => 'lỗi'], 500)]);

        $this->actingAs($this->makeUser())->get('/dashboard')
            ->assertOk()
            ->assertSee('Tổng số phiếu')
            ->assertSee('#2')
            ->assertSee('Không lấy được dữ liệu', false);
    }

    /**
     * Khách chưa đăng nhập bị chuyển về login, trang chủ chuyển tới dashboard.
     */
    public function test_dashboard_requires_login_and_root_redirects(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->actingAs($this->makeUser())->get('/')->assertRedirect('/dashboard');
    }
}
