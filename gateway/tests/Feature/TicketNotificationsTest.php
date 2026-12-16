<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TicketNotificationsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Trang phiếu liệt kê thông báo đã gửi kèm trạng thái gửi, lấy từ notification-service theo mã phiếu.
     */
    public function test_ticket_page_lists_notifications(): void
    {
        Http::fake([
            'repair.test/*' => Http::response(['data' => $this->ticketData()]),
            'notification.test/*' => Http::response(['data' => [
                ['message' => 'Phiếu #7 (SN-OK) của Nguyễn Văn A: Đang sửa', 'status' => 'SENT', 'created_at' => '2026-12-17T02:00:00Z'],
                ['message' => 'Phiếu #7 (SN-OK) của Nguyễn Văn A: Đã tiếp nhận', 'status' => 'FAILED', 'created_at' => '2026-12-17T01:00:00Z']
            ]])
        ]);

        $this->actingAs($this->makeUser('TECHNICIAN'))->get('/tickets/7')
            ->assertOk()
            ->assertSee('Thông báo đã gửi')
            ->assertSee('Đang sửa')
            ->assertSee('(Đã gửi)')
            ->assertSee('(Gửi lỗi, đang thử lại)');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'notification.test/notifications') && str_contains($request->url(), 'ticket_id=7'));
    }

    /**
     * Dịch vụ thông báo chết thì trang phiếu vẫn hiện đủ thông tin, chỉ mục thông báo báo lỗi.
     */
    public function test_ticket_page_survives_notification_service_down(): void
    {
        Http::fake([
            'repair.test/*' => Http::response(['data' => $this->ticketData()]),
            'notification.test/*' => fn () => throw new ConnectionException('down')
        ]);

        $this->actingAs($this->makeUser())->get('/tickets/7')
            ->assertOk()
            ->assertSee('Màn hình sọc')
            ->assertSee('Không lấy được thông báo');
    }
}
