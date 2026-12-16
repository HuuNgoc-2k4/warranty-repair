<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @return array<string, string>
     */
    protected function serviceHeaders(): array
    {
        return ['X-Service-Key' => 'test-key'];
    }

    /**
     * Cấu hình bot Telegram giả cho test (không bao giờ gọi mạng thật vì test dùng Http::fake).
     *
     * @return void
     */
    protected function configureTelegram(): void
    {
        config(['services.telegram.bot_token' => 'TEST:token', 'services.telegram.chat_id' => '-100123']);
    }

    /**
     * @param array $overrides
     * @return array
     */
    protected function eventPayload(array $overrides = []): array
    {
        return $overrides + [
            'event_id' => 'evt-0001',
            'type' => 'TICKET_STATUS_CHANGED',
            'ticket_id' => 7,
            'serial' => 'SN-LAP-001',
            'customer' => 'Nguyễn Văn A',
            'to_status' => 'RECEIVED'
        ];
    }
}
