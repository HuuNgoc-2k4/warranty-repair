<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TechnicianAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kỹ thuật viên luôn chỉ lấy phiếu giao cho mình (không cần mine=1), không thấy nút "Của tôi" và số liệu toàn hệ thống.
     */
    public function test_technician_list_is_always_limited_to_assigned_tickets(): void
    {
        Http::fake(['repair.test/*' => Http::response(['data' => []])]);
        $user = $this->makeUser('TECHNICIAN');

        $this->actingAs($user)->get('/tickets')->assertOk()->assertDontSee('Của tôi');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'technician_id='.$user->id));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/stats'));
    }

    /**
     * Phiếu giao cho người khác thì 403, phiếu của mình thì xem được.
     */
    public function test_technician_cannot_view_unassigned_ticket(): void
    {
        $user = $this->makeUser('TECHNICIAN');
        Http::fake([
            'repair.test/tickets/7' => Http::response(['data' => $this->ticketData(['technician_id' => $user->id + 1])]),
            'repair.test/tickets/8' => Http::response(['data' => $this->ticketData(['id' => 8, 'technician_id' => $user->id])]),
            'notification.test/*' => Http::response(['data' => []]),
            'inventory.test/*' => Http::response(['data' => ['name' => 'Màn hình']])
        ]);

        $this->actingAs($user)->get('/tickets/7')->assertForbidden();
        $this->get('/tickets/8')->assertOk();
    }

    /**
     * Đổi trạng thái hay báo phí công trên phiếu của người khác bị chặn, Repair không nhận lệnh ghi nào.
     */
    public function test_technician_cannot_change_unassigned_ticket(): void
    {
        $user = $this->makeUser('TECHNICIAN');
        Http::fake(['repair.test/*' => Http::response(['data' => $this->ticketData(['technician_id' => $user->id + 1])])]);

        $this->actingAs($user)->post('/tickets/7/status', ['status' => 'REPAIRING', 'labor_fee' => '1000'])->assertForbidden();
        $this->post('/tickets/7/quote', ['labor_fee' => '1000'])->assertForbidden();

        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
    }

    /**
     * Quản trị và tiếp nhận vẫn xem được mọi phiếu.
     */
    public function test_admin_and_staff_see_all_tickets(): void
    {
        Http::fake([
            'repair.test/*' => Http::response(['data' => $this->ticketData(['technician_id' => 55])]),
            'notification.test/*' => Http::response(['data' => []]),
            'inventory.test/*' => Http::response(['data' => ['name' => 'Màn hình']])
        ]);

        $this->actingAs($this->makeUser('STAFF'))->get('/tickets/7')->assertOk();
        auth()->logout();
        $this->actingAs($this->makeUser('ADMIN'))->get('/tickets/7')->assertOk();
    }

    /**
     * Tạo phiếu bắt buộc chọn kỹ thuật viên có thật, tên gửi sang Repair lấy từ DB, popup liệt kê kỹ thuật viên.
     */
    public function test_create_requires_existing_technician(): void
    {
        Http::fake(['*' => Http::response(['data' => [], 'message' => 'x'], 200)]);
        $this->makeTechnician();
        $this->actingAs($this->makeUser('STAFF'));

        $this->get('/tickets')->assertSee('Kỹ thuật viên phụ trách')->assertSee('KTV An');

        $this->post('/tickets', $this->formData(['technician_id' => null]))->assertSessionHasErrors('technician_id');
        $this->post('/tickets', $this->formData(['technician_id' => 12345]))->assertSessionHas('error', 'Kỹ thuật viên không tồn tại.');
        Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/tickets') && $request->method() === 'POST');
    }
}
