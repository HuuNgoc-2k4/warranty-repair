<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param int $partId
     * @return array<int, array<string, mixed>>
     */
    protected function movementsOf(int $partId): array
    {
        return StockMovement::query()->where('part_id', $partId)->orderBy('id')->get()
            ->map(fn (StockMovement $movement) => $movement->only(['type', 'quantity', 'balance_after', 'ref', 'actor']))->all();
    }

    /**
     * Thêm linh kiện ghi dòng nhập ban đầu, tồn 0 thì không ghi.
     */
    public function test_create_part_records_initial_movement(): void
    {
        $id = $this->postJson('/parts', ['name' => 'RAM', 'type' => 'STORAGE', 'price' => 1000, 'available' => 7], $this->serviceHeaders() + ['X-User' => 'admin@gmail.com'])
            ->assertCreated()->json('data.id');
        $emptyId = $this->postJson('/parts', ['name' => 'Rỗng', 'type' => 'STORAGE', 'price' => 1000, 'available' => 0], $this->serviceHeaders())->json('data.id');

        $this->assertSame([['type' => 'INITIAL', 'quantity' => 7, 'balance_after' => 7, 'ref' => null, 'actor' => 'admin@gmail.com']], $this->movementsOf($id));
        $this->assertSame([], $this->movementsOf($emptyId));
    }

    /**
     * Điều chỉnh tay ghi nhập/xuất kèm người thao tác, điều chỉnh lỗi (quá số tồn) không để lại dòng nào.
     */
    public function test_adjustment_records_movement_and_failed_adjustment_leaves_none(): void
    {
        $part = $this->makePart(5);
        $headers = $this->serviceHeaders() + ['X-User' => 'admin@gmail.com'];

        $this->putJson("/parts/{$part->id}", ['name' => $part->name, 'type' => 'STORAGE', 'price' => 1000, 'stock_delta' => 3], $headers)->assertOk();
        $this->putJson("/parts/{$part->id}", ['name' => $part->name, 'type' => 'STORAGE', 'price' => 1000, 'stock_delta' => -2], $headers)->assertOk();
        $this->putJson("/parts/{$part->id}", ['name' => $part->name, 'type' => 'STORAGE', 'price' => 1000, 'stock_delta' => -99], $headers)->assertStatus(409);

        $this->assertSame([
            ['type' => 'ADJUST_IN', 'quantity' => 3, 'balance_after' => 8, 'ref' => null, 'actor' => 'admin@gmail.com'],
            ['type' => 'ADJUST_OUT', 'quantity' => 2, 'balance_after' => 6, 'ref' => null, 'actor' => 'admin@gmail.com']
        ], $this->movementsOf($part->id));
    }

    /**
     * Nhập thêm cộng kho, ghi dòng ADJUST_IN kèm ghi chú và người thao tác, không ghi chú thì dùng "Nhập kho".
     */
    public function test_stock_in_adds_stock_and_records_movement(): void
    {
        $part = $this->makePart(5);
        $headers = $this->serviceHeaders() + ['X-User' => 'admin@gmail.com'];

        $this->postJson("/parts/{$part->id}/stock-in", ['quantity' => 10, 'note' => 'Lô NCC A'], $headers)
            ->assertOk()->assertJsonPath('data.available', 15);
        $this->postJson("/parts/{$part->id}/stock-in", ['quantity' => 1], $headers)->assertOk()->assertJsonPath('data.available', 16);

        $this->assertSame(['Lô NCC A', 'Nhập kho'], StockMovement::query()->where('part_id', $part->id)->orderBy('id')->pluck('note')->all());
        $this->assertSame([
            ['type' => 'ADJUST_IN', 'quantity' => 10, 'balance_after' => 15, 'ref' => null, 'actor' => 'admin@gmail.com'],
            ['type' => 'ADJUST_IN', 'quantity' => 1, 'balance_after' => 16, 'ref' => null, 'actor' => 'admin@gmail.com']
        ], $this->movementsOf($part->id));
    }

    /**
     * Nhập thêm chặn số lượng không hợp lệ và linh kiện không tồn tại, không để lại dòng sổ nào.
     */
    public function test_stock_in_validates_quantity_and_part(): void
    {
        $part = $this->makePart(5);

        foreach ([0, -3, 'abc', null, 100001] as $quantity) {
            $this->postJson("/parts/{$part->id}/stock-in", ['quantity' => $quantity], $this->serviceHeaders())
                ->assertStatus(422)->assertJsonPath('error_code', 'validation_failed');
        }
        $this->postJson('/parts/9999/stock-in', ['quantity' => 2], $this->serviceHeaders())->assertNotFound();

        $this->assertSame(5, $part->refresh()->available);
        $this->assertSame([], $this->movementsOf($part->id));
    }

    /**
     * Giữ, trả, dùng ghi đúng dòng theo ref, gửi lại cùng ref không ghi thêm.
     */
    public function test_reservation_lifecycle_records_movements_once(): void
    {
        $part = $this->makePart(5);
        $headers = $this->serviceHeaders() + ['X-User' => 'staff@gmail.com'];

        $this->postJson('/reservations', ['ref' => 'T1', 'part_id' => $part->id, 'qty' => 2], $headers)->assertCreated();
        $this->postJson('/reservations', ['ref' => 'T1', 'part_id' => $part->id, 'qty' => 2], $headers)->assertOk();
        $this->postJson('/reservations/T1/consume', [], $headers)->assertOk();
        $this->postJson('/reservations/T1/consume', [], $headers)->assertOk();
        $this->postJson('/reservations', ['ref' => 'T2', 'part_id' => $part->id, 'qty' => 1], $headers)->assertCreated();
        $this->postJson('/reservations/T2/release', [], $headers)->assertOk();
        $this->postJson('/reservations/T2/release', [], $headers)->assertOk();

        $this->assertSame([
            ['type' => 'RESERVE', 'quantity' => 2, 'balance_after' => 3, 'ref' => 'T1', 'actor' => 'staff@gmail.com'],
            ['type' => 'CONSUME', 'quantity' => 2, 'balance_after' => 3, 'ref' => 'T1', 'actor' => 'staff@gmail.com'],
            ['type' => 'RESERVE', 'quantity' => 1, 'balance_after' => 2, 'ref' => 'T2', 'actor' => 'staff@gmail.com'],
            ['type' => 'RELEASE', 'quantity' => 1, 'balance_after' => 3, 'ref' => 'T2', 'actor' => 'staff@gmail.com']
        ], $this->movementsOf($part->id));
    }

    /**
     * Hết hàng thì giữ bị từ chối và không ghi dòng nào (giao dịch rollback).
     */
    public function test_rejected_reservation_records_nothing(): void
    {
        $part = $this->makePart(1);

        $this->postJson('/reservations', ['ref' => 'T9', 'part_id' => $part->id, 'qty' => 5], $this->serviceHeaders())->assertStatus(409);

        $this->assertSame([], $this->movementsOf($part->id));
    }

    /**
     * GET /parts/{id}/movements trả mới nhất trước, linh kiện lạ trả 404.
     */
    public function test_movements_endpoint_lists_newest_first(): void
    {
        $part = $this->makePart(5);
        $this->postJson('/reservations', ['ref' => 'T1', 'part_id' => $part->id, 'qty' => 1], $this->serviceHeaders());
        $this->postJson('/reservations/T1/release', [], $this->serviceHeaders());

        $this->getJson("/parts/{$part->id}/movements", $this->serviceHeaders())
            ->assertOk()
            ->assertJsonPath('data.0.type', 'RELEASE')
            ->assertJsonPath('data.1.type', 'RESERVE');
        $this->getJson('/parts/999/movements', $this->serviceHeaders())->assertNotFound();
    }

    /**
     * Cờ sắp hết hàng theo ngưỡng của từng linh kiện và bộ lọc low_stock.
     */
    public function test_low_stock_flag_and_filter(): void
    {
        $low = Part::query()->create(['name' => 'Ít', 'available' => 3, 'low_stock_threshold' => 3]);
        Part::query()->create(['name' => 'Nhiều', 'available' => 4, 'low_stock_threshold' => 3]);

        $this->getJson('/parts', $this->serviceHeaders())->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.is_low_stock', true)
            ->assertJsonPath('data.1.is_low_stock', false);
        $this->getJson('/parts?low_stock=1', $this->serviceHeaders())->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $low->id);

        $this->putJson("/parts/{$low->id}", ['name' => 'Ít', 'type' => 'STORAGE', 'price' => 1, 'low_stock_threshold' => 1], $this->serviceHeaders())
            ->assertOk()->assertJsonPath('data.is_low_stock', false);
        $this->putJson("/parts/{$low->id}", ['name' => 'Ít', 'type' => 'STORAGE', 'price' => 1, 'low_stock_threshold' => -1], $this->serviceHeaders())->assertStatus(422);
    }
}
