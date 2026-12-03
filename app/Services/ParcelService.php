<?php

namespace App\Services;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Models\Merchant;
use App\Models\Parcel;
use App\Models\ParcelEvent;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ParcelStatusUpdated;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

class ParcelService
{
    public function create(Merchant $merchant, array $data, ?User $by = null): Parcel
    {
        return DB::transaction(function () use ($merchant, $data, $by) {
            $weight = (float) ($data['weight'] ?? 1);

            $parcel = Parcel::create([
                ...$data,
                'tracking_code' => Parcel::generateTrackingCode(),
                'merchant_id' => $merchant->id,
                'branch_id' => $data['branch_id'] ?? $merchant->branch_id,
                'pickup_address' => $data['pickup_address'] ?? $merchant->address,
                'weight' => $weight,
                'cod_amount' => $data['cod_amount'] ?? 0,
                'delivery_charge' => $data['delivery_charge'] ?? $merchant->chargeFor($weight),
                'status' => ParcelStatus::Pending,
                'created_by' => $by?->id,
            ]);

            $event = $this->log($parcel, ParcelStatus::Pending, 'Parcel created and awaiting pickup', by: $by);
            $this->notify($parcel, $event);

            return $parcel;
        });
    }

    /** Move a parcel to a new status, recording an event (the milestone). */
    public function transition(Parcel $parcel, ParcelStatus $to, ?User $by = null, ?string $location = null, ?string $note = null): ParcelEvent
    {
        if (! $parcel->status->canTransitionTo($to)) {
            throw new InvalidArgumentException("Cannot move parcel from {$parcel->status->label()} to {$to->label()}.");
        }

        if ($by?->role === Role::Rider && ! in_array($to, ParcelStatus::riderStatuses(), true)) {
            throw new InvalidArgumentException('Riders cannot set this status.');
        }

        if ($to === ParcelStatus::OutForDelivery && ! $parcel->rider_id) {
            throw new InvalidArgumentException('Assign a rider before sending the parcel out for delivery.');
        }

        $event = DB::transaction(function () use ($parcel, $to, $by, $location, $note) {
            $parcel->status = $to;

            if ($to === ParcelStatus::Delivered) {
                $parcel->delivered_at = now();
                $parcel->rider_commission = $parcel->rider?->commissionFor($parcel) ?? 0;
            }

            $parcel->save();

            return $this->log($parcel, $to, $to->label(), $location, $note, $by);
        });

        $this->notify($parcel, $event);

        return $event;
    }

    /**
     * Record a custom tracking update (e.g. "Held at customs") without changing the core status.
     * $notify: send the customer an SMS/email for this update.
     */
    public function addUpdate(Parcel $parcel, string $title, ?User $by = null, ?string $location = null, ?string $note = null, bool $public = true, bool $notify = false): ParcelEvent
    {
        if ($parcel->status->isFinal()) {
            throw new InvalidArgumentException('This parcel is closed; no further updates can be added.');
        }

        $event = $this->log($parcel, $parcel->status, $title, $location, $note, $by, $public);
        $parcel->touch();

        if ($notify && $public) {
            $this->notify($parcel, $event, force: true);
        }

        return $event;
    }

    /**
     * Admin correction: set any core status, outside the normal flow.
     * Blocked when it would undo a delivery that has already been included in a payout.
     */
    public function override(Parcel $parcel, ParcelStatus $to, User $by, ?string $location = null, ?string $note = null): ParcelEvent
    {
        if (! $by->isAdmin()) {
            throw new InvalidArgumentException('Only administrators can override a status.');
        }
        if ($to === $parcel->status) {
            throw new InvalidArgumentException("The parcel is already {$to->label()}.");
        }
        if ($parcel->status === ParcelStatus::Delivered && ($parcel->merchant_payout_id || $parcel->rider_payout_id)) {
            throw new InvalidArgumentException('This delivery is already part of a payout. Cancel the payout first to change its status.');
        }

        $from = $parcel->status;
        $event = DB::transaction(function () use ($parcel, $to, $by, $location, $note, $from) {
            $parcel->status = $to;
            if ($to === ParcelStatus::Delivered) {
                $parcel->delivered_at = now();
                $parcel->rider_commission = $parcel->rider?->commissionFor($parcel) ?? 0;
            } elseif ($from === ParcelStatus::Delivered) {
                $parcel->delivered_at = null;
                $parcel->rider_commission = null;
            }
            $parcel->save();

            $this->log($parcel, $to, "Status corrected from {$from->label()} to {$to->label()}", note: $note, by: $by, public: false);

            return $this->log($parcel, $to, $to->label(), $location, $note, $by);
        });

        $this->notify($parcel, $event);

        return $event;
    }

    public function assignRider(Parcel $parcel, User $rider, ?User $by = null): void
    {
        if ($rider->role !== Role::Rider) {
            throw new InvalidArgumentException('Selected user is not a rider.');
        }
        if ($parcel->status->isFinal()) {
            throw new InvalidArgumentException('Cannot assign a rider to a closed parcel.');
        }

        $parcel->update(['rider_id' => $rider->id]);

        // Automatic milestone: internal only, not shown on the public tracking page.
        $this->log($parcel, $parcel->status, 'Rider assigned', note: "Assigned to {$rider->name}", by: $by, public: false);
    }

    public function log(Parcel $parcel, ParcelStatus $status, string $title, ?string $location = null, ?string $note = null, ?User $by = null, bool $public = true): ParcelEvent
    {
        return $parcel->events()->create([
            'status' => $status,
            'title' => $title,
            'location' => $location ?: $by?->branch?->name,
            'note' => $note,
            'is_public' => $public,
            'user_id' => $by?->id,
        ]);
    }

    /** $force: true sends the customer update regardless of the per-status settings (custom updates). */
    private function notify(Parcel $parcel, ParcelEvent $event, bool $force = false): void
    {
        if (! $force && ! in_array($parcel->status->value, Setting::notifyStatuses(), true)) {
            return;
        }

        $routes = array_filter(['mail' => $parcel->recipient_email, 'sms' => $parcel->recipient_phone]);
        if ($routes) {
            $customer = new AnonymousNotifiable;
            foreach ($routes as $channel => $route) {
                $customer->route($channel === 'sms' ? 'sms' : $channel, $route);
            }
            $customer->notify(new ParcelStatusUpdated($parcel, $event));
        }

        $merchant = $parcel->merchant;
        if (! $force && $merchant->notify_email && $merchant->email && in_array($parcel->status, [ParcelStatus::Delivered, ParcelStatus::Returned, ParcelStatus::FailedDelivery], true)) {
            Notification::route('mail', $merchant->email)->notify(new ParcelStatusUpdated($parcel, $event, forMerchant: true));
        }
    }
}
