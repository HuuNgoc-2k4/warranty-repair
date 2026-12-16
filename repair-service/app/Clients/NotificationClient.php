<?php

namespace App\Clients;

class NotificationClient extends ServiceClient
{
    /**
     * @return string
     */
    protected function baseUrl(): string
    {
        return (string) config('services.notification_url');
    }

    /**
     * @return string
     */
    protected function serviceName(): string
    {
        return 'notification';
    }

    /**
     * Gửi một sự kiện; idempotent theo event_id nên gửi lại an toàn.
     *
     * @param array $event event_id, type, ticket_id, serial, customer, to_status
     * @return array
     */
    public function notify(array $event): array
    {
        return $this->send('POST', '/notifications', $event);
    }
}
