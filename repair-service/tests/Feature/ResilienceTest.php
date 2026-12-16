<?php

namespace Tests\Feature;

use App\Support\CircuitBreaker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ResilienceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Không có X-Request-Id thì tự sinh, có mã hợp lệ thì giữ nguyên, mã bẩn bị bỏ.
     */
    public function test_request_id_is_generated_echoed_or_sanitized(): void
    {
        $generated = $this->getJson('/tickets', $this->serviceHeaders())->headers->get('X-Request-Id');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $generated);

        $this->getJson('/tickets/999', $this->serviceHeaders(['X-Request-Id' => 'trace-12345']))
            ->assertNotFound()
            ->assertHeader('X-Request-Id', 'trace-12345');

        $sanitized = $this->getJson('/tickets', $this->serviceHeaders(['X-Request-Id' => 'bad id!']))->headers->get('X-Request-Id');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $sanitized);
    }

    /**
     * Mã truy vết của request vào được chuyển tiếp sang Warranty và Inventory.
     */
    public function test_request_id_is_forwarded_to_other_services(): void
    {
        $this->fakeServices();

        $this->createTicket('key-trace', [], ['X-Request-Id' => 'trace-12345'])->assertCreated();

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'warranty.test') && $request->hasHeader('X-Request-Id', 'trace-12345'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'inventory.test') && $request->hasHeader('X-Request-Id', 'trace-12345'));
    }

    /**
     * Người thao tác (X-User) được chuyển tiếp sang Inventory để ghi sổ kho, giá trị bẩn bị bỏ.
     */
    public function test_actor_is_forwarded_to_inventory(): void
    {
        $this->fakeServices();

        $this->createTicket('key-actor', [], ['X-User' => 'staff@gmail.com'])->assertCreated();
        $this->createTicket('key-bad', [], ['X-User' => "evil\nname"])->assertCreated();

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'inventory.test') && $request->hasHeader('X-User', 'staff@gmail.com'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'inventory.test') && $request->hasHeader('X-User', "evil\nname"));
    }

    /**
     * Warranty lỗi liên tiếp đủ ngưỡng thì mạch mở: lần sau báo 503 ngay mà không gọi mạng.
     */
    public function test_circuit_opens_after_consecutive_failures(): void
    {
        $this->fakeServices();

        for ($i = 0; $i < CircuitBreaker::FAILURE_THRESHOLD; $i++) {
            $this->createTicket("down-{$i}", ['serial' => 'SN-DOWN'])->assertStatus(503);
        }
        $sentBefore = count(Http::recorded());

        $this->createTicket('down-open', ['serial' => 'SN-DOWN'])->assertStatus(503)->assertJsonPath('error_code', 'warranty_unavailable');

        $this->assertSame($sentBefore, count(Http::recorded()));
        $this->assertTrue(app(CircuitBreaker::class)->isOpen('warranty'));
    }

    /**
     * Một lần thành công xóa bộ đếm lỗi nên lỗi rời rạc không làm mở mạch.
     */
    public function test_success_resets_failure_count(): void
    {
        $this->fakeServices();

        for ($i = 0; $i < CircuitBreaker::FAILURE_THRESHOLD - 1; $i++) {
            $this->createTicket("down-{$i}", ['serial' => 'SN-DOWN'])->assertStatus(503);
        }
        $this->createTicket('ok-1')->assertCreated();
        $this->createTicket('down-last', ['serial' => 'SN-DOWN'])->assertStatus(503);

        $this->assertFalse(app(CircuitBreaker::class)->isOpen('warranty'));
    }

    /**
     * Lỗi nghiệp vụ 4xx (serial lạ) là dịch vụ vẫn sống nên không tính vào mạch.
     */
    public function test_client_errors_do_not_open_circuit(): void
    {
        $this->fakeServices();

        for ($i = 0; $i <= CircuitBreaker::FAILURE_THRESHOLD; $i++) {
            $this->createTicket("unknown-{$i}", ['serial' => 'SN-NOPE'])->assertStatus(422);
        }

        $this->assertFalse(app(CircuitBreaker::class)->isOpen('warranty'));
    }
}
