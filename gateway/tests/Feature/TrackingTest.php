<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    /**
     * Khách chưa đăng nhập vào được trang tra cứu và thấy trạng thái, chi phí, mốc thời gian.
     */
    public function test_guest_can_track_ticket(): void
    {
        Http::fake(['repair.test/*' => Http::response(['data' => [[
            'id' => 7, 'status' => 'DONE', 'in_warranty' => false, 'total_fee' => 550000,
            'timeline' => [['status' => 'RECEIVED', 'at' => '2026-12-01T03:00:00+00:00'], ['status' => 'DONE', 'at' => '2026-12-02T03:00:00+00:00']]
        ]]])]);

        $this->get('/track')->assertOk()->assertSee('Tra cứu phiếu bảo hành')
            ->assertSee('<option value="phone"', false)->assertDontSee('Chỉ cần một trong hai');
        $this->post('/track', ['id' => 7, 'phone' => '0901234567'])
            ->assertOk()->assertSee('Phiếu bảo hành #7')->assertSee('Sửa xong')->assertSee('550.000 ₫')->assertSee('Đã tiếp nhận');
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/tickets/lookup') && $request['id'] === 7);
    }

    /**
     * Chỉ nhập mã phiếu hoặc chỉ nhập số điện thoại đều được, số điện thoại có thể ra nhiều phiếu.
     */
    public function test_track_with_one_field_and_multiple_results(): void
    {
        $ticket = fn (int $id, string $status) => ['id' => $id, 'status' => $status, 'in_warranty' => true, 'total_fee' => 0, 'timeline' => [['status' => $status, 'at' => '2026-12-01T03:00:00+00:00']]];
        Http::fake(['repair.test/*' => Http::response(['data' => [$ticket(9, 'REPAIRING'), $ticket(7, 'DONE')]])]);

        $this->post('/track', ['id' => '', 'phone' => '0901234567'])
            ->assertOk()->assertSee('Có 2 phiếu bảo hành')->assertSee('Phiếu bảo hành #9')->assertSee('Phiếu bảo hành #7');
        Http::assertSent(fn (Request $request) => $request['id'] === null && $request['phone'] === '0901234567');

        $this->post('/track', ['id' => '7'])->assertOk();
        Http::assertSent(fn (Request $request) => $request['id'] === 7 && $request['phone'] === null);
    }

    /**
     * Sai thông tin chỉ báo không tìm thấy, dữ liệu sai định dạng không gọi Repair.
     */
    public function test_not_found_and_validation(): void
    {
        Http::fake(['repair.test/*' => Http::response(['message' => 'Không tìm thấy phiếu bảo hành phù hợp.', 'error_code' => 'ticket_not_found'], 404)]);

        $this->post('/track', ['id' => 7, 'phone' => '0999999999'])->assertOk()->assertSee('Không tìm thấy phiếu bảo hành phù hợp.');
        Http::assertSentCount(1);

        $this->post('/track', ['id' => 'abc', 'phone' => 'x'])->assertOk()->assertSee('Mã phiếu bảo hành phải là số.');
        $this->post('/track', ['id' => '', 'phone' => ''])->assertOk()->assertSee('Vui lòng nhập mã phiếu hoặc số điện thoại.');
        Http::assertSentCount(1);
    }

    /**
     * Từ lần thứ 11 trong một phút bị chặn 429 và không còn gọi sang Repair.
     */
    public function test_rate_limited(): void
    {
        Http::fake(['repair.test/*' => Http::response(['message' => 'Không tìm thấy phiếu bảo hành phù hợp.', 'error_code' => 'ticket_not_found'], 404)]);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/track', ['id' => 7, 'phone' => '0999999999'])->assertOk();
        }
        $this->post('/track', ['id' => 7, 'phone' => '0999999999'])->assertStatus(429);
        Http::assertSentCount(10);
    }
}
