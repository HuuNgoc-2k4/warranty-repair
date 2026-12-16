<?php

namespace Tests\Feature;

use App\Models\OutboxEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeInventory;
use Tests\TestCase;

class TicketCostTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Giá linh kiện được chốt từ lượt giữ vào phiếu; trong bảo hành khách trả 0 dù có phí công.
     */
    public function test_in_warranty_ticket_is_free(): void
    {
        $this->fakeServices();

        $id = $this->createTicket('key-1', ['qty' => 2])->assertCreated()
            ->assertJsonPath('data.unit_price', FakeInventory::UNIT_PRICE)
            ->assertJsonPath('data.total_fee', 0)
            ->json('data.id');
        $this->postJson("/tickets/{$id}/quote", ['labor_fee' => 150000], $this->serviceHeaders())
            ->assertOk()->assertJsonPath('data.labor_fee', 150000)->assertJsonPath('data.total_fee', 0);
    }

    /**
     * Ngoài bảo hành: tổng = giá chốt x số lượng + phí công; sửa phí công tính lại, ghi lịch sử, không sinh thông báo.
     */
    public function test_out_of_warranty_total_and_quote_history(): void
    {
        $this->fakeServices();
        $id = $this->createTicket('key-1', ['serial' => 'SN-OLD', 'qty' => 2])->assertCreated()
            ->assertJsonPath('data.in_warranty', false)
            ->assertJsonPath('data.total_fee', FakeInventory::UNIT_PRICE * 2)
            ->json('data.id');
        $eventsBefore = OutboxEvent::query()->count();

        $this->postJson("/tickets/{$id}/quote", ['labor_fee' => 100000], $this->serviceHeaders())
            ->assertOk()->assertJsonPath('data.total_fee', FakeInventory::UNIT_PRICE * 2 + 100000);

        $this->getJson("/tickets/{$id}", $this->serviceHeaders())
            ->assertJsonPath('data.events.2.note', 'Cập nhật phí công: 100.000 ₫');
        $this->assertSame($eventsBefore, OutboxEvent::query()->count());
    }

    /**
     * Phí công chỉ chỉnh được tới lúc sửa xong: phiếu đã trả khách, hủy hoặc thất bại thì 409; số âm hoặc quá lớn bị từ chối.
     */
    public function test_quote_rules(): void
    {
        $this->fakeServices();
        $id = $this->createTicket('key-1')->json('data.id');

        $this->postJson("/tickets/{$id}/quote", ['labor_fee' => -1], $this->serviceHeaders())->assertStatus(422);
        $this->postJson("/tickets/{$id}/quote", ['labor_fee' => 10000001], $this->serviceHeaders())->assertStatus(422);
        $this->postJson("/tickets/{$id}/quote", [], $this->serviceHeaders())->assertStatus(422);
        $this->postJson('/tickets/999/quote', ['labor_fee' => 1], $this->serviceHeaders())->assertNotFound();

        foreach (['REPAIRING', 'DONE'] as $status) {
            $this->postJson("/tickets/{$id}/status", ['status' => $status], $this->serviceHeaders())->assertOk();
            $this->postJson("/tickets/{$id}/quote", ['labor_fee' => 5], $this->serviceHeaders())->assertOk();
        }
        $this->postJson("/tickets/{$id}/status", ['status' => 'RETURNED'], $this->serviceHeaders())->assertOk();
        $this->postJson("/tickets/{$id}/quote", ['labor_fee' => 5], $this->serviceHeaders())->assertStatus(409)->assertJsonPath('error_code', 'ticket_not_open');
    }

    /**
     * Phân công lưu id và tên kỹ thuật viên, ghi lịch sử, lọc được theo technician_id; chỉ khi phiếu đang tiếp nhận/sửa.
     */
    public function test_assign_and_filter_by_technician(): void
    {
        $this->fakeServices();
        $first = $this->createTicket('key-1')->json('data.id');
        $this->createTicket('key-2');

        $this->postJson("/tickets/{$first}/assign", ['technician_id' => 4, 'technician_name' => 'Kỹ thuật viên A'], $this->serviceHeaders())
            ->assertOk()->assertJsonPath('data.technician_id', 4)->assertJsonPath('data.technician_name', 'Kỹ thuật viên A');
        $this->getJson("/tickets/{$first}", $this->serviceHeaders())->assertJsonPath('data.events.2.note', 'Phân công cho Kỹ thuật viên A');

        $this->getJson('/tickets?technician_id=4', $this->serviceHeaders())->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $first);
        $this->getJson('/tickets', $this->serviceHeaders())->assertJsonCount(2, 'data');
        $this->getJson('/tickets?technician_id=abc', $this->serviceHeaders())->assertStatus(422);

        $this->postJson("/tickets/{$first}/assign", ['technician_id' => 0, 'technician_name' => 'X'], $this->serviceHeaders())->assertStatus(422);
        $this->postJson("/tickets/{$first}/assign", ['technician_id' => 5], $this->serviceHeaders())->assertStatus(422);

        $this->postJson("/tickets/{$first}/cancel", [], $this->serviceHeaders())->assertOk();
        $this->postJson("/tickets/{$first}/assign", ['technician_id' => 5, 'technician_name' => 'B'], $this->serviceHeaders())->assertStatus(409);
    }

    /**
     * Giữ lại sau timeout (commit-then-timeout) vẫn chốt đúng giá từ lượt giữ tra được.
     */
    public function test_price_is_snapshotted_after_unknown_reserve_outcome(): void
    {
        $this->fakeServices()->queues['reserve'] = ['commit_timeout'];

        $this->createTicket('key-1')->assertCreated()->assertJsonPath('data.status', 'RECEIVED')->assertJsonPath('data.unit_price', FakeInventory::UNIT_PRICE);
    }
}
