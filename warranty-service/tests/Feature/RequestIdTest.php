<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestIdTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Phản hồi luôn có X-Request-Id: tự sinh khi thiếu, giữ nguyên mã hợp lệ, bỏ mã bẩn.
     */
    public function test_response_carries_request_id(): void
    {
        $path = '/warranty/NOPE';
        $headers = ['X-Service-Key' => config('services.service_key')];

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $this->getJson($path, $headers)->headers->get('X-Request-Id'));
        $this->getJson($path, $headers + ['X-Request-Id' => 'trace-12345'])->assertHeader('X-Request-Id', 'trace-12345');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $this->getJson($path, $headers + ['X-Request-Id' => 'bad id!'])->headers->get('X-Request-Id'));
    }
}
