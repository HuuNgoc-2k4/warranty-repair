<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param string $status
     * @param int $partId
     * @param int $qty
     * @param bool $inWarranty
     * @return Ticket
     */
    protected function ticketOf(string $status, int $partId, int $qty, bool $inWarranty = true): Ticket
    {
        return Ticket::query()->create($this->ticketPayload(['part_id' => $partId, 'qty' => $qty]) + [
            'in_warranty' => $inWarranty,
            'status' => $status,
            'idempotency_key' => 'k-'.uniqid(),
            'request_hash' => 'x'
        ]);
    }

    /**
     * Thống kê đếm theo trạng thái (đủ mọi trạng thái kể cả 0), bảo hành, và chỉ tính linh kiện của phiếu đã giữ được kho.
     */
    public function test_stats_summarizes_tickets(): void
    {
        $this->ticketOf('RECEIVED', 1, 2);
        $this->ticketOf('DONE', 1, 3, false);
        $this->ticketOf('RETURNED', 2, 1);
        $this->ticketOf('CANCELLED', 2, 50);
        $this->ticketOf('FAILED', 3, 99);
        $old = $this->ticketOf('RECEIVED', 3, 1);
        Ticket::query()->whereKey($old->id)->update(['created_at' => now()->subDays(3)]);

        $this->getJson('/stats', $this->serviceHeaders())
            ->assertOk()
            ->assertJsonPath('data.total', 6)
            ->assertJsonPath('data.by_status.RECEIVED', 2)
            ->assertJsonPath('data.by_status.DONE', 1)
            ->assertJsonPath('data.by_status.REPAIRING', 0)
            ->assertJsonPath('data.in_warranty', 5)
            ->assertJsonPath('data.out_of_warranty', 1)
            ->assertJsonPath('data.created_today', 5)
            ->assertJsonPath('data.top_parts', [['part_id' => 1, 'qty' => 5], ['part_id' => 2, 'qty' => 1], ['part_id' => 3, 'qty' => 1]]);
    }

    /**
     * Chưa có phiếu nào thì mọi số là 0 và danh sách trống, thiếu key bị từ chối.
     */
    public function test_stats_when_empty_and_requires_key(): void
    {
        $this->getJson('/stats')->assertStatus(401);
        $this->getJson('/stats', $this->serviceHeaders())
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.top_parts', []);
    }
}
