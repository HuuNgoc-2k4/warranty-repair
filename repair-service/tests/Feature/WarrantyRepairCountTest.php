<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarrantyRepairCountTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Phiếu trong bảo hành khi sửa xong thì báo Warranty đúng một lần theo ref T{id}, chỉ lúc DONE, không phải REPAIRING.
     */
    public function test_done_in_warranty_records_repair_once(): void
    {
        $this->fakeServices();
        $id = $this->createTicket('key-1')->json('data.id');

        $this->postJson("/tickets/{$id}/status", ['status' => 'REPAIRING'], $this->serviceHeaders())->assertOk();
        $this->assertSame([], $this->warrantyRepairs);

        $this->postJson("/tickets/{$id}/status", ['status' => 'DONE'], $this->serviceHeaders())->assertOk()->assertJsonPath('data.status', 'DONE');
        $this->postJson("/tickets/{$id}/status", ['status' => 'DONE'], $this->serviceHeaders())->assertOk();

        $this->assertSame([['serial' => 'SN-OK', 'ref' => "T{$id}"]], $this->warrantyRepairs);
    }

    /**
     * Hết bảo hành thì không tính vào hạn mức.
     */
    public function test_out_of_warranty_is_not_counted(): void
    {
        $this->fakeServices();
        $id = $this->createTicket('key-1', ['serial' => 'SN-OLD'])->json('data.id');

        foreach (['REPAIRING', 'DONE'] as $status) {
            $this->postJson("/tickets/{$id}/status", ['status' => $status], $this->serviceHeaders())->assertOk();
        }

        $this->assertSame([], $this->warrantyRepairs);
    }

    /**
     * Warranty không trả lời: phiếu giữ nguyên REPAIRING (không đếm thiếu), gửi lại khi Warranty sống thì sang DONE.
     */
    public function test_warranty_down_rolls_back_and_retry_succeeds(): void
    {
        $this->fakeServices();
        $id = $this->createTicket('key-1')->json('data.id');
        $this->postJson("/tickets/{$id}/status", ['status' => 'REPAIRING'], $this->serviceHeaders())->assertOk();

        $this->warrantyRepairDown = true;
        $this->postJson("/tickets/{$id}/status", ['status' => 'DONE'], $this->serviceHeaders())->assertStatus(503);
        $this->getJson("/tickets/{$id}", $this->serviceHeaders())->assertJsonPath('data.status', 'REPAIRING');

        $this->warrantyRepairDown = false;
        $this->postJson("/tickets/{$id}/status", ['status' => 'DONE'], $this->serviceHeaders())->assertOk()->assertJsonPath('data.status', 'DONE');
        $this->assertCount(1, $this->warrantyRepairs);
    }
}
