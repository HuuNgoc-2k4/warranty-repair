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

        $response->assertJsonPath('data.id', $id)->assertJsonPath('data.status', 'RECEIVED')->assertJsonPath('data.total_fee', 550000);
        $this->assertSame(['id', 'in_warranty', 'status', 'timeline', 'total_fee'], collect($response->json('data'))->keys()->sort()->values()->all());
        $statuses = array_column($response->json('data.timeline'), 'status');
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
     * Thiếu hoặc sai định dạng bị từ chối, cần service key như mọi endpoint.
     */
    public function test_validation_and_service_key(): void
    {
        $this->postJson('/tickets/lookup', ['id' => 1, 'phone' => '0901234567'])->assertStatus(401);
        $this->postJson('/tickets/lookup', ['phone' => '0901234567'], $this->serviceHeaders())->assertStatus(422);
        $this->postJson('/tickets/lookup', ['id' => 1, 'phone' => 'abc'], $this->serviceHeaders())->assertStatus(422);
    }
}
