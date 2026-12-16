<?php

namespace App\Repositories;

use App\Enums\OutboxStatus;
use App\Models\OutboxEvent;
use Illuminate\Database\Eloquent\Collection;

class OutboxRepository
{
    /**
     * @param array $data
     * @return OutboxEvent
     */
    public function create(array $data): OutboxEvent
    {
        return OutboxEvent::query()->create($data);
    }

    /**
     * Sự kiện chưa gửi, cũ nhất trước để thông báo của một phiếu đến đúng thứ tự.
     *
     * @param int $limit
     * @return Collection
     */
    public function pending(int $limit): Collection
    {
        return OutboxEvent::query()->where('status', OutboxStatus::PENDING->value)->orderBy('id')->limit($limit)->get();
    }

    /**
     * @param OutboxEvent $event
     * @return void
     */
    public function markSent(OutboxEvent $event): void
    {
        $event->update(['status' => OutboxStatus::SENT->value, 'last_error' => null, 'sent_at' => now(), 'attempts' => $event->attempts + 1]);
    }

    /**
     * Gửi lỗi tạm thời: giữ PENDING để lượt sau thử lại.
     *
     * @param OutboxEvent $event
     * @param string $error
     * @return void
     */
    public function markFailed(OutboxEvent $event, string $error): void
    {
        $event->update(['last_error' => $error, 'attempts' => $event->attempts + 1]);
    }

    /**
     * Bên nhận từ chối vĩnh viễn (dữ liệu sai): thử lại cũng vô ích nên ngừng gửi, vẫn giữ dòng để điều tra.
     *
     * @param OutboxEvent $event
     * @param string $error
     * @return void
     */
    public function markDead(OutboxEvent $event, string $error): void
    {
        $event->update(['status' => OutboxStatus::DEAD->value, 'last_error' => $error, 'attempts' => $event->attempts + 1]);
    }
}
