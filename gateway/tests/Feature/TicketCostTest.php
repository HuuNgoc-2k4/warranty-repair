<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TicketCostTest extends TestCase
{
    use RefreshDatabase;

    protected array $ticketOverrides = [];

    protected bool $faked = false;

    /**
     * Đặt dữ liệu phiếu mà Repair giả trả về; gọi lại để đổi giữa chừng (Http::fake gọi lần hai không thay được stub cũ nên dùng closure).
     *
     * @param array $ticket
     * @return void
     */
    protected function fakeTicket(array $ticket = []): void
    {
        $this->ticketOverrides = $ticket;
        if ($this->faked) {
            return;
        }
        $this->faked = true;
        Http::fake([
            'repair.test/*' => fn () => Http::response(['data' => $this->ticketData($this->ticketOverrides)]),
            'notification.test/*' => Http::response(['data' => []])
        ]);
    }

    /**
     * Trong bảo hành thì "Miễn phí"; ngoài bảo hành hiện giá chốt, phí công và tổng cùng tên kỹ thuật viên.
     */
    public function test_page_shows_cost_and_technician(): void
    {
        $this->fakeTicket(['in_warranty' => true, 'technician_name' => 'Kỹ thuật viên A']);
        $this->actingAs($this->makeUser())->get('/tickets/7')
            ->assertOk()->assertSee('Miễn phí (trong bảo hành)')->assertSee('Kỹ thuật viên A')->assertSee('450.000 ₫ × 1')->assertSee('100.000 ₫');

        $this->fakeTicket(['in_warranty' => false, 'total_fee' => 550000, 'technician_name' => null]);
        $this->get('/tickets/7')->assertOk()->assertSee('550.000 ₫')->assertSee('Chưa phân công')->assertDontSee('Miễn phí');
    }

    /**
     * Form phân công chỉ cho quản trị/tiếp nhận, form phí công chỉ cho quản trị/kỹ thuật; ẩn khi phiếu đã đóng.
     */
    public function test_forms_follow_role_and_status(): void
    {
        $this->fakeTicket(['status' => 'REPAIRING']);
        User::query()->create(['name' => 'Kỹ thuật B', 'email' => 'tech-b@gmail.com', 'password' => 'password', 'role' => 'TECHNICIAN']);
        User::query()->create(['name' => 'Quản lý X', 'email' => 'boss@gmail.com', 'password' => 'password', 'role' => 'ADMIN']);

        $this->actingAs($this->makeUser('STAFF'))->get('/tickets/7')->assertSee('Phân công')->assertSee('Kỹ thuật B')->assertDontSee('Quản lý X')->assertDontSee('Cập nhật phí công');
        auth()->logout();
        $this->actingAs($this->makeUser('TECHNICIAN'))->get('/tickets/7')->assertDontSee('-- Chọn kỹ thuật viên --')->assertSee('Cập nhật phí công');

        $this->fakeTicket(['status' => 'RETURNED']);
        $this->actingAs(User::query()->where('email', 'boss@gmail.com')->firstOrFail())->get('/tickets/7')->assertDontSee('Phân công')->assertDontSee('Cập nhật phí công');
    }

    /**
     * Phân công: tên gửi sang Repair lấy từ DB gateway (không tin form); id lạ hoặc không phải kỹ thuật viên bị chặn trước khi gọi.
     */
    public function test_assign_uses_name_from_database(): void
    {
        Http::fake(['repair.test/*' => Http::response(['data' => $this->ticketData()])]);
        $tech = User::query()->create(['name' => 'Kỹ thuật B', 'email' => 'tech-b@gmail.com', 'password' => 'password', 'role' => 'TECHNICIAN']);
        $staff = $this->makeUser('STAFF');

        $this->actingAs($staff)->post('/tickets/7/assign', ['technician_id' => $tech->id, 'technician_name' => 'Kẻ giả mạo'])->assertSessionHas('success', 'Đã phân công cho Kỹ thuật B.');
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/tickets/7/assign')
            && $request['technician_id'] === $tech->id
            && $request['technician_name'] === 'Kỹ thuật B');

        Http::fake();
        $this->post('/tickets/7/assign', ['technician_id' => $staff->id])->assertSessionHas('error', 'Kỹ thuật viên không tồn tại.');
        $this->post('/tickets/7/assign', ['technician_id' => 'abc'])->assertSessionHas('error');
        Http::assertNothingSent();
    }

    /**
     * Phí công: kỹ thuật viên cập nhật được, nhân viên tiếp nhận bị 403, số âm bị chặn trước khi gọi.
     */
    public function test_quote_permissions_and_validation(): void
    {
        Http::fake(['repair.test/*' => Http::response(['data' => $this->ticketData()])]);

        $this->actingAs($this->makeUser('STAFF'))->post('/tickets/7/quote', ['labor_fee' => 1000])->assertForbidden();
        Http::assertNothingSent();
        auth()->logout();
        User::query()->delete();

        $this->actingAs($this->makeUser('TECHNICIAN'))->post('/tickets/7/assign', ['technician_id' => 1])->assertForbidden();
        $this->post('/tickets/7/quote', ['labor_fee' => -5])->assertSessionHas('error');
        Http::assertNothingSent();
        $this->post('/tickets/7/quote', ['labor_fee' => 120000])->assertSessionHas('success');
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/tickets/7/quote') && $request['labor_fee'] === 120000);
    }

    /**
     * "Phiếu giao cho tôi" lọc theo id người đang đăng nhập.
     */
    public function test_my_tickets_filter(): void
    {
        Http::fake(['repair.test/*' => Http::response(['data' => []])]);
        $user = $this->makeUser('TECHNICIAN');

        $this->actingAs($user)->get('/tickets?mine=1')->assertOk();

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'technician_id='.$user->id));
    }
}
