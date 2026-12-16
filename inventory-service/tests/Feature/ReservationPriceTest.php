<?php

namespace Tests\Feature;

use App\Models\Part;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationPriceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Lượt giữ chốt giá hiện tại của linh kiện; đổi giá sau đó không làm đổi lượt giữ cũ, gửi lại cùng ref vẫn trả giá cũ.
     */
    public function test_reservation_snapshots_price_at_reserve_time(): void
    {
        $part = Part::query()->create(['name' => 'Pin', 'available' => 5, 'price' => 450000]);

        $this->postJson('/reservations', ['ref' => 'T1', 'part_id' => $part->id, 'qty' => 1], $this->serviceHeaders())
            ->assertCreated()->assertJsonPath('data.unit_price', 450000);

        $part->update(['price' => 600000]);

        $this->postJson('/reservations', ['ref' => 'T1', 'part_id' => $part->id, 'qty' => 1], $this->serviceHeaders())
            ->assertOk()->assertJsonPath('data.unit_price', 450000);
        $this->getJson('/reservations/T1', $this->serviceHeaders())->assertJsonPath('data.unit_price', 450000);
        $this->postJson('/reservations', ['ref' => 'T2', 'part_id' => $part->id, 'qty' => 1], $this->serviceHeaders())
            ->assertCreated()->assertJsonPath('data.unit_price', 600000);
    }
}
