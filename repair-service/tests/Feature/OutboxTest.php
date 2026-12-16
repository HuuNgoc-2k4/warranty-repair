<?php

namespace Tests\Feature;

use App\Models\OutboxEvent;
use App\Services\OutboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OutboxTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, string> Trạng thái đích của các sự kiện trong outbox, theo thứ tự
     */
    protected function queuedStatuses(): array
    {
        return OutboxEvent::query()->orderBy('id')->get()->map(fn (OutboxEvent $event) => $event->payload['to_status'])->all();
    }

    /**
     * Mỗi lần đổi trạng thái (trừ PENDING nội bộ) ghi đúng một sự kiện cùng giao dịch; gửi lại cùng key không ghi thêm.
     */
    public function test_status_changes_enqueue_events(): void
    {
        $this->fakeServices();

        $id = $this->createTicket('key-1')->assertCreated()->json('data.id');
        $this->createTicket('key-1')->assertOk();
        $this->postJson("/tickets/{$id}/status", ['status' => 'REPAIRING'], $this->serviceHeaders())->assertOk();
        $this->postJson("/tickets/{$id}/status", ['status' => 'REPAIRING'], $this->serviceHeaders())->assertOk();

        $this->assertSame(['RECEIVED', 'REPAIRING'], $this->queuedStatuses());
        $this->assertSame(
            ['ticket_id' => $id, 'serial' => 'SN-OK', 'customer' => 'Nguyễn Văn A', 'to_status' => 'RECEIVED'],
            OutboxEvent::query()->orderBy('id')->firstOrFail()->payload
        );
    }

    /**
     * Hủy và thất bại cũng sinh sự kiện; thao tác bị từ chối (chuyển bước sai) thì không.
     */
    public function test_cancel_failure_and_rejected_transition(): void
    {
        $this->fakeServices();

        $id = $this->createTicket('key-1')->json('data.id');
        $this->postJson("/tickets/{$id}/status", ['status' => 'DONE'], $this->serviceHeaders())->assertStatus(422);
        $this->postJson("/tickets/{$id}/cancel", [], $this->serviceHeaders())->assertOk();
        $this->inventory->queues['reserve'] = ['out_of_stock'];
        $this->createTicket('key-2')->assertStatus(409);

        $this->assertSame(['RECEIVED', 'CANCELLED', 'FAILED'], $this->queuedStatuses());
    }

    /**
     * Relay gửi theo thứ tự kèm event_id, đánh dấu SENT; lượt sau không gửi lại.
     */
    public function test_relay_sends_pending_events_once(): void
    {
        $this->fakeServices();
        $id = $this->createTicket('key-1')->json('data.id');
        $this->postJson("/tickets/{$id}/status", ['status' => 'REPAIRING'], $this->serviceHeaders());
        Http::fake(['notification.test/*' => Http::response(['data' => []], 201)]);

        $this->assertSame(['sent' => 2, 'failed' => 0], app(OutboxService::class)->relayPending());
        $this->assertSame(['sent' => 0, 'failed' => 0], app(OutboxService::class)->relayPending());

        $first = OutboxEvent::query()->orderBy('id')->firstOrFail();
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'notification.test/notifications')
            && $request->hasHeader('X-Service-Key', 'test-key')
            && $request['event_id'] === $first->event_id
            && $request['type'] === 'TICKET_STATUS_CHANGED'
            && $request['to_status'] === 'RECEIVED');
        $this->assertSame(0, OutboxEvent::query()->where('status', 'PENDING')->count());
    }

    /**
     * Notification chết thì sự kiện nằm lại PENDING, dừng ở sự kiện đầu để giữ thứ tự; khi sống lại gửi đủ.
     */
    public function test_relay_keeps_order_and_recovers_after_outage(): void
    {
        $this->fakeServices();
        $id = $this->createTicket('key-1')->json('data.id');
        $this->postJson("/tickets/{$id}/status", ['status' => 'REPAIRING'], $this->serviceHeaders());
        $down = true;
        Http::fake(['notification.test/*' => function () use (&$down) {
            return $down ? throw new ConnectionException('down') : Http::response(['data' => []]);
        }]);

        $this->assertSame(['sent' => 0, 'failed' => 1], app(OutboxService::class)->relayPending());
        $this->assertSame(2, OutboxEvent::query()->where('status', 'PENDING')->count());
        $this->assertSame(1, OutboxEvent::query()->orderBy('id')->firstOrFail()->attempts);
        $this->assertSame(0, OutboxEvent::query()->orderByDesc('id')->firstOrFail()->attempts);

        $down = false;

        $this->assertSame(['sent' => 2, 'failed' => 0], app(OutboxService::class)->relayPending());
    }

    /**
     * Bên nhận từ chối vì dữ liệu sai (422) thì DEAD và đi tiếp sự kiện sau, không kẹt cả hàng đợi.
     */
    public function test_relay_marks_rejected_event_dead_and_continues(): void
    {
        $this->fakeServices();
        $id = $this->createTicket('key-1')->json('data.id');
        $this->postJson("/tickets/{$id}/status", ['status' => 'REPAIRING'], $this->serviceHeaders());
        Http::fake(['notification.test/*' => Http::sequence()
            ->push(['message' => 'sai', 'error_code' => 'validation_failed'], 422)
            ->push(['data' => []], 201)]);

        $this->assertSame(['sent' => 1, 'failed' => 1], app(OutboxService::class)->relayPending());

        $this->assertSame(['DEAD', 'SENT'], OutboxEvent::query()->orderBy('id')->pluck('status')->all());
    }

    /**
     * Chưa cấu hình NOTIFICATION_URL thì relay không gọi mạng và để nguyên sự kiện.
     */
    public function test_relay_does_nothing_without_notification_url(): void
    {
        $this->fakeServices();
        $this->createTicket('key-1');
        config(['services.notification_url' => '']);

        $this->assertSame(['sent' => 0, 'failed' => 0], app(OutboxService::class)->relayPending());

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'notification'));
        $this->assertSame(1, OutboxEvent::query()->where('status', 'PENDING')->count());
    }

    /**
     * Lệnh outbox:relay --once chạy một lượt rồi thoát.
     */
    public function test_relay_command_runs_once(): void
    {
        $this->fakeServices();
        $this->createTicket('key-1');
        Http::fake(['notification.test/*' => Http::response(['data' => []], 201)]);

        $this->artisan('outbox:relay --once')->expectsOutputToContain('gửi 1')->assertSuccessful();

        $this->assertSame(1, OutboxEvent::query()->where('status', 'SENT')->count());
    }
}
