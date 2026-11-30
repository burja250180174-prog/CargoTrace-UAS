<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;

class TrackingEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isOperator() || $user->isCustomer();
    }

    public function view(User $user, TrackingEvent $trackingEvent): bool
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return $user->isCustomer() && $trackingEvent->shipment?->customer_id === $user->id;
    }

    public function create(User $user, ?Shipment $shipment = null): bool
    {
        return $user->isAdmin() || $user->isOperator();
    }

    /**
     * Tracking events are immutable historical evidence.
     */
    public function update(User $user, TrackingEvent $trackingEvent): bool
    {
        return false;
    }

    /**
     * Tracking events cannot be deleted by users.
     */
    public function delete(User $user, TrackingEvent $trackingEvent): bool
    {
        return false;
    }
}
