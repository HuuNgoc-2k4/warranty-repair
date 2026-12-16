<?php

namespace App\Repositories;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Collection;

class NotificationRepository
{
    /**
     * @param string $eventId
     * @return Notification|null
     */
    public function findByEventId(string $eventId): ?Notification
    {
        return Notification::query()->where('event_id', $eventId)->first();
    }

    /**
     * @param array $data
     * @return Notification
     */
    public function create(array $data): Notification
    {
        return Notification::query()->create($data);
    }

    /**
     * @param int|null $ticketId Null thì lấy của mọi phiếu
     * @param int $limit
     * @return Collection
     */
    public function latest(?int $ticketId, int $limit): Collection
    {
        return Notification::query()
            ->when($ticketId, fn ($query) => $query->where('ticket_id', $ticketId))
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
