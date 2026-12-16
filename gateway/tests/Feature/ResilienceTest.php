<?php

namespace Tests\Feature;

use App\Support\CircuitBreaker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ResilienceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Mọi phản hồi của gateway mang X-Request-Id, mã hợp lệ từ ngoài được giữ nguyên.
     */
    public function test_response_carries_request_id(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $this->get('/login')->headers->get('X-Request-Id'));

        $this->get('/login', ['X-Request-Id' => 'trace-12345'])->assertHeader('X-Request-Id', 'trace-12345');
    }

    /**
     * Mã truy vết được chuyển tiếp sang dịch vụ phía sau.
     */
    public function test_request_id_is_forwarded_to_services(): void
    {
        Http::fake(['repair.test/*' => Http::response(['data' => []])]);

        $this->actingAs($this->makeUser())->get('/tickets', ['X-Request-Id' => 'trace-12345'])->assertOk();

        Http::assertSent(fn (Request $request) => $request->hasHeader('X-Request-Id', 'trace-12345'));
    }

    /**
     * Repair lỗi liên tiếp đủ ngưỡng thì mạch mở: trang vẫn hiện, báo ngay và không gọi mạng nữa.
     */
    public function test_circuit_opens_and_stops_calling_service(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));
        $user = $this->makeUser();

        for ($i = 0; $i < CircuitBreaker::FAILURE_THRESHOLD; $i++) {
            $this->actingAs($user)->get('/tickets')->assertOk()->assertSee('Không kết nối được dịch vụ repair');
        }
        $sentBefore = count(Http::recorded());

        $this->actingAs($user)->get('/tickets')->assertOk()->assertSee('đang tạm ngưng');

        $this->assertSame($sentBefore, count(Http::recorded()));
    }

    /**
     * Mạch của dịch vụ này không chặn dịch vụ khác, và 4xx không làm mở mạch.
     */
    public function test_circuit_is_per_service_and_ignores_client_errors(): void
    {
        $breaker = app(CircuitBreaker::class);
        for ($i = 0; $i < CircuitBreaker::FAILURE_THRESHOLD; $i++) {
            $breaker->recordFailure('repair');
        }
        $this->assertTrue($breaker->isOpen('repair'));
        $this->assertFalse($breaker->isOpen('inventory'));

        Http::fake(['inventory.test/*' => Http::response(['message' => 'x'], 404)]);
        $user = $this->makeUser();
        for ($i = 0; $i <= CircuitBreaker::FAILURE_THRESHOLD; $i++) {
            $this->actingAs($user)->get('/inventory');
        }
        $this->assertFalse($breaker->isOpen('inventory'));
    }
}
