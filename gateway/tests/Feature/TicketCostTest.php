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
     * Đặt dữ liệu phiếu mà Repair giả trả về, gọi lại để đổi giữa chừng (Http::fake gọi lần hai không thay được stub cũ nên dùng closure).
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
            'repair.test/*' => fn () => Http::response(['data' => $this->ticketData($this->ticketOverrides + ['technician_id' => auth()->id()])]),
            'notification.test/*' => Http::response(['data' => []])
        ]);
    }

    /**
     * Trong bảo hành thì "Miễn phí", ngoài bảo hành hiện giá chốt, phí công và tổng cùng tên kỹ thuật viên.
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
     * Cột bên phải chỉ hiển thị phí và kỹ thuật viên, không còn form phân công hay form cập nhật phí công.
     */
    public function test_sidebar_has_no_assign_or_fee_forms(): void
    {
        $this->fakeTicket(['status' => 'REPAIRING', 'technician_name' => 'Kỹ thuật B']);
        User::query()->create(['name' => 'Kỹ thuật B', 'email' => 'tech-b@gmail.com', 'password' => 'password', 'role' => 'TECHNICIAN']);

        foreach (['STAFF', 'TECHNICIAN', 'ADMIN'] as $role) {
            $this->actingAs($this->makeUser($role))->get('/tickets/7')->assertOk()
                ->assertSee('Kỹ thuật B')->assertDontSee('Chọn kỹ thuật viên')->assertDontSee('Cập nhật phí công')->assertDontSee('name="technician_id"', false);
            auth()->logout();
            User::query()->where('email', strtolower($role).'@gmail.com')->delete();
        }
    }

    /**
     * Phân công: tên gửi sang Repair lấy từ DB gateway (không tin form), id lạ hoặc không phải kỹ thuật viên bị chặn trước khi gọi.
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
     * Bắt đầu sửa: kỹ thuật viên nhập phí công trong hộp xác nhận, gateway chốt phí công trước rồi mới đổi trạng thái.
     */
    public function test_start_repair_saves_labor_fee_then_changes_status(): void
    {
        $this->fakeTicket(['status' => 'RECEIVED']);
        $this->actingAs($this->makeUser('TECHNICIAN'))->get('/tickets/7')->assertOk()->assertSee('id="start-repair"', false)->assertSee('name="labor_fee"', false);

        $this->post('/tickets/7/status', ['status' => 'REPAIRING', 'labor_fee' => '150000'])->assertSessionHas('success');

        $urls = collect(Http::recorded())->map(fn ($pair) => $pair[0]->url())->filter(fn ($url) => str_contains($url, '/quote') || str_contains($url, '/status'))->values()->all();
        $this->assertSame(['http://repair.test/tickets/7/quote', 'http://repair.test/tickets/7/status'], $urls);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/quote') && $request['labor_fee'] === 150000);
    }

    /**
     * Phí công gửi kèm bị chặn khi sai định dạng, không gọi Repair. Phiếu đang sửa thì không còn hộp xác nhận.
     */
    public function test_start_repair_validates_fee_and_modal_only_when_starting(): void
    {
        $this->fakeTicket(['status' => 'REPAIRING']);
        $this->actingAs($this->makeUser('TECHNICIAN'))->get('/tickets/7')->assertOk()->assertDontSee('id="start-repair"', false);
        Http::fake();

        $this->post('/tickets/7/status', ['status' => 'REPAIRING', 'labor_fee' => '-5'])->assertSessionHas('error');
        $this->post('/tickets/7/status', ['status' => 'REPAIRING', 'labor_fee' => 'abc'])->assertSessionHas('error');
        Http::assertNothingSent();
    }

    /**
     * Phí công: kỹ thuật viên cập nhật được, nhân viên tiếp nhận bị 403, số âm bị chặn trước khi gọi.
     */
    public function test_quote_permissions_and_validation(): void
    {
        Http::fake(['repair.test/*' => $this->ticketAssignedToMe()]);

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
