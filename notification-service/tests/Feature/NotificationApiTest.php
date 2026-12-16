<?php

namespace Tests\Feature;

use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Có cấu hình bot thì gửi tới Telegram đúng chat với nội dung tiếng Việt và lưu SENT; thiếu key bị từ chối.
     */
    public function test_sends_message_to_telegram(): void
    {
        $this->configureTelegram();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        $this->postJson('/notifications', $this->eventPayload())->assertStatus(401);
        $this->postJson('/notifications', $this->eventPayload(), $this->serviceHeaders())
            ->assertCreated()
            ->assertJsonPath('data.status', 'SENT')
            ->assertJsonPath('data.message', 'Phiếu #7 (SN-LAP-001) của Nguyễn Văn A: Đã tiếp nhận');

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.telegram.org/botTEST:token/sendMessage'
            && $request['chat_id'] === '-100123'
            && $request['text'] === 'Phiếu #7 (SN-LAP-001) của Nguyễn Văn A: Đã tiếp nhận'
            && !isset($request['parse_mode']));
    }

    /**
     * Nhận lại cùng event_id không gửi tin lần hai (consumer idempotent) và trả 200.
     */
    public function test_replayed_event_is_not_sent_twice(): void
    {
        $this->configureTelegram();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        $this->postJson('/notifications', $this->eventPayload(), $this->serviceHeaders())->assertCreated();
        $this->postJson('/notifications', $this->eventPayload(), $this->serviceHeaders())->assertOk()->assertJsonPath('data.status', 'SENT');

        Http::assertSentCount(1);
        $this->assertSame(1, Notification::query()->count());
    }

    /**
     * Chưa cấu hình Telegram thì vẫn lưu bản ghi SKIPPED và trả thành công để outbox không kẹt; không gọi mạng.
     */
    public function test_unconfigured_telegram_is_skipped_without_network(): void
    {
        Http::fake();

        $this->postJson('/notifications', $this->eventPayload(), $this->serviceHeaders())
            ->assertCreated()
            ->assertJsonPath('data.status', 'SKIPPED');

        Http::assertNothingSent();
    }

    /**
     * Telegram lỗi thì trả 503 và lưu FAILED; gửi lại cùng event_id sẽ thử lại và thành SENT, chỉ một bản ghi.
     */
    public function test_failed_delivery_is_retried_with_same_event_id(): void
    {
        $this->configureTelegram();
        Http::fake(['api.telegram.org/*' => Http::sequence()
            ->push(['ok' => false, 'description' => 'Bad Gateway'], 502)
            ->pushFailedConnection()
            ->push(['ok' => true])]);

        $this->postJson('/notifications', $this->eventPayload(), $this->serviceHeaders())->assertStatus(503)->assertJsonPath('error_code', 'delivery_failed');
        $this->assertSame('FAILED', Notification::query()->firstOrFail()->status);

        $this->postJson('/notifications', $this->eventPayload(), $this->serviceHeaders())->assertStatus(503);
        $this->postJson('/notifications', $this->eventPayload(), $this->serviceHeaders())->assertOk()->assertJsonPath('data.status', 'SENT');

        $this->assertSame(1, Notification::query()->count());
        $this->assertNotNull(Notification::query()->firstOrFail()->sent_at);
    }

    /**
     * Token của bot không được lọt vào phản hồi lỗi hay log.
     */
    public function test_token_is_not_leaked_on_failure(): void
    {
        $this->configureTelegram();
        Http::fake(['api.telegram.org/*' => fn () => throw new ConnectionException('cURL error for https://api.telegram.org/botTEST:token/sendMessage')]);

        $response = $this->postJson('/notifications', $this->eventPayload(), $this->serviceHeaders())->assertStatus(503);

        $this->assertStringNotContainsString('TEST:token', $response->getContent());
        $this->assertStringNotContainsString('TEST:token', (string) Notification::query()->firstOrFail()->error);
    }

    /**
     * Dữ liệu sai bị từ chối trước khi lưu hay gửi.
     */
    public function test_validation(): void
    {
        $this->configureTelegram();
        Http::fake();

        foreach ([['event_id' => 'bad id!'], ['to_status' => 'NOPE'], ['type' => 'X'], ['ticket_id' => 0], ['customer' => '']] as $override) {
            $this->postJson('/notifications', $this->eventPayload($override), $this->serviceHeaders())->assertStatus(422)->assertJsonPath('error_code', 'validation_failed');
        }

        Http::assertNothingSent();
        $this->assertSame(0, Notification::query()->count());
    }

    /**
     * Danh sách lọc theo phiếu, mới nhất trước.
     */
    public function test_lists_notifications_by_ticket(): void
    {
        Http::fake();
        $this->postJson('/notifications', $this->eventPayload(['event_id' => 'e1']), $this->serviceHeaders());
        $this->postJson('/notifications', $this->eventPayload(['event_id' => 'e2', 'to_status' => 'REPAIRING']), $this->serviceHeaders());
        $this->postJson('/notifications', $this->eventPayload(['event_id' => 'e3', 'ticket_id' => 8]), $this->serviceHeaders());

        $this->getJson('/notifications?ticket_id=7', $this->serviceHeaders())
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.event_id', 'e2');
        $this->getJson('/notifications', $this->serviceHeaders())->assertJsonCount(3, 'data');
        $this->getJson('/notifications?ticket_id=abc', $this->serviceHeaders())->assertStatus(422);
    }
}
