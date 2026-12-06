<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

/** Who may see or change a shipment. Customers only see their own. */
class ShipmentPolicy
{
    public function viewAny(User $user): bool { return true; }

    /** Customers may only see their own shipments. */
    public function view(User $user, Shipment $shipment): bool
    {
        return $user->canManageShipments() || $shipment->customer_id === $user->id;
    }

    public function create(User $user): bool { return $user->canManageShipments(); }

    /** Admin can edit anything; an operator cannot edit a shipment that is already DELIVERED (closed). */
    public function update(User $user, Shipment $shipment): bool
    {
        return $user->isAdmin() || ($user->isOperator() && !$shipment->isDelivered());
    }

    public function delete(User $user, Shipment $shipment): bool { return $user->isAdmin(); }

    /** Tracking events, status changes and exceptions. */
    public function manageTracking(User $user, Shipment $shipment): bool { return $user->canManageShipments(); }
}
