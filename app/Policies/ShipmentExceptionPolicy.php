<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

/** Who may report and update exceptions (admin and operator). */
class ShipmentExceptionPolicy
{
    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->canManageShipments();
    }
}
