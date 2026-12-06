<?php

namespace App\Policies;

use App\Models\User;

/** Who may manage carriers (admin and operator). */
class CarrierPolicy
{
    public function viewAny(User $user): bool { return $user->canManageShipments(); }
    public function create(User $user): bool { return $user->isAdmin(); }
    public function update(User $user): bool { return $user->isAdmin(); }
    public function delete(User $user): bool { return $user->isAdmin(); }
}
