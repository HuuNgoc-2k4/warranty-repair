<?php

namespace App\Repositories;

use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Collection;

class StockMovementRepository
{
    /**
     * @param array $data
     * @return StockMovement
     */
    public function create(array $data): StockMovement
    {
        return StockMovement::query()->create($data);
    }

    /**
     * Các biến động gần nhất của một linh kiện, mới nhất trước.
     *
     * @param int $partId
     * @param int $limit
     * @return Collection
     */
    public function latestForPart(int $partId, int $limit): Collection
    {
        return StockMovement::query()->where('part_id', $partId)->orderByDesc('id')->limit($limit)->get();
    }
}
