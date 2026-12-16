<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketLookupTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Đúng mã và số điện thoại (kể cả khác dấu cách/gạch) trả thông tin tối thiểu và dòng thời gian không có ghi chú nội bộ.
     */
    public function test_lookup_returns_minimal_public_view(): void
    {
        $this->fakeServices();
        $id = $this->createTicket('key-1', ['serial' => 'SN-OLD', 'phone' => '0901 234 567'])->json('data.id');
        $this->postJson("/tickets/{$id}/assign", ['technician_id' => 4, 'technician_name' => 'KTV'], $this->serviceHeaders())->assertOk();
        $this->postJson("/tickets/{$id}/quote", ['labor_fee' => 100000], $this->serviceHeaders())->assertOk();

        $response = $this->postJson('/tickets/lookup', ['id' => $id, 'phone' => '0901-234-567'], $this->serviceHeaders())->assertOk();

        $response->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.status', 'RECEIVED')->assertJsonPath('data.0.total_fee', 550000);
        $this->assertSame(['id', 'in_warranty', 'status', 'timeline', 'total_fee'], collect($response->json('data.0'))->keys()->sort()->values()->all());
        $statuses = array_column($response->json('data.0.timeline'), 'status');
        $this->assertSame(['PENDING', 'RECEIVED'], $statuses);
        $this->assertStringNotContainsString('KTV', $response->getContent());
        $this->assertStringNotContainsString('Nguyễn', $response->getContent());
    }

    /**
     * Sai số điện thoại và mã không tồn tại cho cùng một phản hồi, không lộ mã nào có thật.
     */
    public function test_wrong_phone_and_unknown_id_look_identical(): void
    {
        $this->fakeServices();
        $id = $this->createTicket('key-1', ['phone' => '0901234567'])->json('data.id');

        $wrongPhone = $this->postJson('/tickets/lookup', ['id' => $id, 'phone' => '0999999999'], $this->serviceHeaders());
        $unknownId = $this->postJson('/tickets/lookup', ['id' => 9999, 'phone' => '0901234567'], $this->serviceHeaders());

        $wrongPhone->assertStatus(404)->assertJsonPath('error_code', 'ticket_not_found');
        $this->assertSame($wrongPhone->getContent(), $unknownId->getContent());
    }

    /**
     * Chỉ nhập mã phiếu thì tra được đúng phiếu đó, chỉ nhập số điện thoại (khác định dạng cũng khớp)
     * thì trả các phiếu của số đó, mới nhất trước, không lẫn phiếu của số khác.
     */
    public function test_lookup_by_id_only_or_phone_only(): void
    {
        $this->fakeServices();
        $first = $this->createTicket('key-1', ['phone' => '0901 234 567'])->json('data.id');
        $second = $this->createTicket('key-2', ['phone' => '0901-234-567'])->json('data.id');
        $other = $this->createTicket('key-3', ['phone' => '0988888888'])->json('data.id');

        $byId = $this->postJson('/tickets/lookup', ['id' => $first], $this->serviceHeaders())->assertOk();
        $this->assertSame([$first], array_column($byId->json('data'), 'id'));

        $byPhone = $this->postJson('/tickets/lookup', ['phone' => '0901234567'], $this->serviceHeaders())->assertOk();
        $this->assertSame([$second, $first], array_column($byPhone->json('data'), 'id'));
        $this->assertNotContains($other, array_column($byPhone->json('data'), 'id'));

        $this->postJson('/tickets/lookup', ['phone' => '0911111111'], $this->serviceHeaders())->assertStatus(404)->assertJsonPath('error_code', 'ticket_not_found');
        // Nhập cả hai thì phải cùng khớp
        $this->postJson('/tickets/lookup', ['id' => $other, 'phone' => '0901234567'], $this->serviceHeaders())->assertStatus(404);
    }

    /**
     * Chỉ trả tối đa LOOKUP_LIMIT phiếu khi tra bằng số điện thoại.
     */
    public function test_lookup_by_phone_is_capped(): void
    {
        $this->fakeServices();
        for ($i = 1; $i <= 12; $i++) {
            $this->createTicket("key-{$i}", ['phone' => '0901234567']);
        }

        $this->postJson('/tickets/lookup', ['phone' => '0901234567'], $this->serviceHeaders())->assertOk()->assertJsonCount(10, 'data');
    }

    /**
     * Thiếu hoặc sai định dạng bị từ chối, cần service key như mọi endpoint.
     */
    public function test_validation_and_service_key(): void
    {
        $this->postJson('/tickets/lookup', ['id' => 1, 'phone' => '0901234567'])->assertStatus(401);
        $this->postJson('/tickets/lookup', [], $this->serviceHeaders())->assertStatus(422);
        $this->postJson('/tickets/lookup', ['id' => 1, 'phone' => 'abc'], $this->serviceHeaders())->assertStatus(422);
    }
}
