<?php

namespace App\Repositories;

use App\Models\WarrantyRepair;

class WarrantyRepairRepository
{
    /**
     * @param string $ref
     * @return WarrantyRepair|null
     */
    public function findByRef(string $ref): ?WarrantyRepair
    {
        return WarrantyRepair::query()->where('ref', $ref)->first();
    }

    /**
     * @param array $data
     * @return WarrantyRepair
     */
    public function create(array $data): WarrantyRepair
    {
        return WarrantyRepair::query()->create($data);
    }
}
