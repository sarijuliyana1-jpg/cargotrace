<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Collection;

/** Creates in-app notifications for the people involved in a shipment. */
class NotificationService
{
    public function notify(User|iterable $users, string $title, string $message, ?string $url = null): void
    {
        $users = $users instanceof User ? [$users] : $users;

        foreach ($users as $user) {
            AppNotification::create([
                'user_id' => $user->id,
                'title' => $title,
                'message' => $message,
                'url' => $url,
            ]);
        }
    }

    /** Notify the shipment's customer and all staff, except the person who caused the change. */
    public function forShipment(Shipment $shipment, string $title, string $message, ?User $except = null): void
    {
        $recipients = $this->recipients($shipment)->reject(fn (User $u) => $except && $u->id === $except->id);
        $this->notify($recipients, $title, $message, route('shipments.show', $shipment));
    }

    private function recipients(Shipment $shipment): Collection
    {
        return User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR])
            ->orWhere('id', $shipment->customer_id)
            ->get();
    }
}
