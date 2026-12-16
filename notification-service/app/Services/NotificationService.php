<?php

namespace App\Services;

use App\Clients\TelegramClient;
use App\Enums\NotificationStatus;
use App\Enums\TicketStatus;
use App\Exceptions\DeliveryFailedException;
use App\Models\Notification;
use App\Repositories\NotificationRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;

class NotificationService
{
    public const LIST_LIMIT = 50;

    protected const CHANNEL = 'TELEGRAM';

    /**
     * @param NotificationRepository $notifications
     * @param TelegramClient $telegram
     */
    public function __construct(
        protected NotificationRepository $notifications,
        protected TelegramClient $telegram
    ) {
    }

    /**
     * @param int|null $ticketId
     * @return Collection
     */
    public function list(?int $ticketId): Collection
    {
        return $this->notifications->latest($ticketId, self::LIST_LIMIT);
    }

    /**
     * Nhận một sự kiện từ outbox của Repair và gửi tin. Idempotent theo event_id: sự kiện đã gửi (hoặc đã bỏ qua
     * vì chưa cấu hình) trả lại bản ghi cũ; sự kiện từng gửi lỗi thì gửi lại lần này, nên bên gọi cứ gửi lại tới khi nhận 2xx.
     *
     * @param array $data event_id, type, ticket_id, serial, customer, to_status
     * @return array{notification: Notification, created: bool}
     * @throws DeliveryFailedException
     */
    public function deliver(array $data): array
    {
        $existing = $this->notifications->findByEventId($data['event_id']);
        if ($existing && in_array($existing->status, [NotificationStatus::SENT->value, NotificationStatus::SKIPPED->value], true)) {
            return ['notification' => $existing, 'created' => false];
        }

        try {
            $notification = $existing ?? $this->notifications->create([
                'event_id' => $data['event_id'],
                'type' => $data['type'],
                'ticket_id' => $data['ticket_id'],
                'to_status' => $data['to_status'],
                'channel' => self::CHANNEL,
                'message' => $this->compose($data),
                'status' => NotificationStatus::PENDING->value
            ]);
        } catch (UniqueConstraintViolationException) {
            // Cùng event_id gửi song song: bản kia đang xử lý
            return ['notification' => $this->notifications->findByEventId($data['event_id']), 'created' => false];
        }

        $this->send($notification);

        return ['notification' => $notification->refresh(), 'created' => !$existing];
    }

    /**
     * Chưa cấu hình Telegram thì đánh dấu SKIPPED (không lỗi, để dev chạy được không cần bot); gửi lỗi thì lưu FAILED rồi ném lên.
     *
     * @param Notification $notification
     * @return void
     * @throws DeliveryFailedException
     */
    protected function send(Notification $notification): void
    {
        if (!$this->telegram->isConfigured()) {
            $notification->update(['status' => NotificationStatus::SKIPPED->value, 'error' => 'Chưa cấu hình Telegram.']);

            return;
        }

        try {
            $this->telegram->send($notification->message);
        } catch (DeliveryFailedException $e) {
            $notification->update(['status' => NotificationStatus::FAILED->value, 'error' => $e->getMessage()]);
            throw $e;
        }
        $notification->update(['status' => NotificationStatus::SENT->value, 'error' => null, 'sent_at' => now()]);
    }

    /**
     * @param array $data
     * @return string
     */
    protected function compose(array $data): string
    {
        $label = TicketStatus::tryFrom($data['to_status'])?->label() ?? $data['to_status'];

        return "Phiếu #{$data['ticket_id']} ({$data['serial']}) của {$data['customer']}: {$label}";
    }
}
