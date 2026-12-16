<?php

namespace App\Services;

use App\Clients\NotificationClient;
use App\Enums\OutboxStatus;
use App\Exceptions\BusinessException;
use App\Exceptions\RemoteUnavailableException;
use App\Models\Ticket;
use App\Repositories\OutboxRepository;
use Illuminate\Support\Str;

class OutboxService
{
    public const TYPE_STATUS_CHANGED = 'TICKET_STATUS_CHANGED';

    public const BATCH_SIZE = 50;

    /**
     * @param OutboxRepository $outbox
     * @param NotificationClient $notification
     */
    public function __construct(
        protected OutboxRepository $outbox,
        protected NotificationClient $notification
    ) {
    }

    /**
     * Ghi sự kiện đổi trạng thái vào outbox. Phải gọi trong cùng giao dịch với việc đổi trạng thái phiếu:
     * phiếu đã đổi thì chắc chắn có sự kiện, phiếu rollback thì sự kiện cũng mất, bất kể dịch vụ thông báo sống hay chết.
     *
     * @param Ticket $ticket
     * @param string $to
     * @return void
     */
    public function enqueueStatusChange(Ticket $ticket, string $to): void
    {
        $this->outbox->create([
            'event_id' => (string) Str::uuid(),
            'type' => self::TYPE_STATUS_CHANGED,
            'payload' => [
                'ticket_id' => $ticket->id,
                'serial' => $ticket->serial,
                'customer' => $ticket->customer,
                'to_status' => $to
            ],
            'status' => OutboxStatus::PENDING->value
        ]);
    }

    /**
     * Gửi các sự kiện đang chờ sang notification-service theo thứ tự. Dịch vụ nhận lỗi/không trả lời thì dừng lượt này
     * (giữ thứ tự, lượt sau thử lại từ sự kiện cũ nhất); bị từ chối vì dữ liệu sai thì đánh dấu DEAD và đi tiếp.
     * Gửi lại an toàn vì bên nhận khử trùng theo event_id (giao ít nhất một lần).
     *
     * @return array{sent: int, failed: int}
     */
    public function relayPending(): array
    {
        $summary = ['sent' => 0, 'failed' => 0];
        if ((string) config('services.notification_url') === '') {
            return $summary;
        }

        foreach ($this->outbox->pending(self::BATCH_SIZE) as $event) {
            try {
                $this->notification->notify(['event_id' => $event->event_id, 'type' => $event->type] + $event->payload);
                $this->outbox->markSent($event);
                $summary['sent']++;
            } catch (RemoteUnavailableException $e) {
                $this->outbox->markFailed($event, $e->getMessage());
                $summary['failed']++;
                break;
            } catch (BusinessException $e) {
                $this->outbox->markDead($event, $e->getMessage());
                $summary['failed']++;
            }
        }

        return $summary;
    }
}
