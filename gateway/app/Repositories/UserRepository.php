<?php

namespace App\Repositories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserRepository
{
    /**
     * Kỹ thuật viên có thể được phân công phiếu.
     *
     * @return Collection
     */
    public function technicians(): Collection
    {
        return User::query()->where('role', UserRole::TECHNICIAN->value)->orderBy('name')->get();
    }

    /**
     * @param int $id
     * @return User|null Null nếu id không tồn tại hoặc không phải kỹ thuật viên
     */
    public function findTechnician(int $id): ?User
    {
        return User::query()->whereKey($id)->where('role', UserRole::TECHNICIAN->value)->first();
    }
}
