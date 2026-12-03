<?php

namespace App\Policies;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Models\Parcel;
use App\Models\User;

class ParcelPolicy
{
    public function view(User $user, Parcel $parcel): bool
    {
        return match (true) {
            $user->isAdmin() => true,
            $user->role->isBranch() => $parcel->branch_id === $user->branch_id,
            $user->role->isMerchant() => $parcel->merchant_id === $user->merchant_id,
            $user->role === Role::Rider => $parcel->rider_id === $user->id,
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->role !== Role::Rider;
    }

    public function update(User $user, Parcel $parcel): bool
    {
        if (! $this->view($user, $parcel) || $parcel->status->isFinal()) {
            return false;
        }

        return $user->role->isOperations() || ($user->role->isMerchant() && $parcel->isEditableDetails());
    }

    public function updateStatus(User $user, Parcel $parcel): bool
    {
        if (! $this->view($user, $parcel) || $parcel->status->isFinal()) {
            return false;
        }

        if ($user->role === Role::Rider) {
            return $this->riderStatuses($parcel) !== [];
        }

        return $user->role->isOperations();
    }

    /** Custom tracking updates: operations staff, or the assigned rider. */
    public function addUpdate(User $user, Parcel $parcel): bool
    {
        if (! $this->view($user, $parcel) || $parcel->status->isFinal()) {
            return false;
        }

        return $user->role->isOperations() || $user->role === Role::Rider;
    }

    /** Admins may set any status to correct mistakes. */
    public function overrideStatus(User $user, Parcel $parcel): bool
    {
        return $user->isAdmin();
    }

    public function assignRider(User $user, Parcel $parcel): bool
    {
        return $user->role->isOperations() && $this->view($user, $parcel) && ! $parcel->status->isFinal();
    }

    public function cancel(User $user, Parcel $parcel): bool
    {
        return $user->role !== Role::Rider && $this->view($user, $parcel) && $parcel->status === ParcelStatus::Pending;
    }

    public function delete(User $user, Parcel $parcel): bool
    {
        return $user->isAdmin();
    }

    /** @return list<ParcelStatus> statuses this user may move the parcel to */
    public function allowedStatuses(User $user, Parcel $parcel): array
    {
        if (! $this->updateStatus($user, $parcel)) {
            return [];
        }

        return $user->role === Role::Rider ? $this->riderStatuses($parcel) : $parcel->status->nextStatuses();
    }

    private function riderStatuses(Parcel $parcel): array
    {
        return array_values(array_filter(
            $parcel->status->nextStatuses(),
            fn (ParcelStatus $s) => in_array($s, ParcelStatus::riderStatuses(), true),
        ));
    }
}
