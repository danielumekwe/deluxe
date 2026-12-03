<?php

namespace App\Enums;

enum ParcelStatus: string
{
    case Pending = 'pending';
    case PickedUp = 'picked_up';
    case AtBranch = 'at_branch';
    case InTransit = 'in_transit';
    case OutForDelivery = 'out_for_delivery';
    case FailedDelivery = 'failed_delivery';
    case Delivered = 'delivered';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Pickup',
            self::PickedUp => 'Picked Up',
            self::AtBranch => 'At Branch',
            self::InTransit => 'In Transit',
            self::OutForDelivery => 'Out for Delivery',
            self::FailedDelivery => 'Delivery Attempt Failed',
            self::Delivered => 'Delivered',
            self::Returned => 'Returned to Merchant',
            self::Cancelled => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::PickedUp, self::AtBranch => 'bg-sky-100 text-sky-800',
            self::InTransit, self::OutForDelivery => 'bg-indigo-100 text-indigo-800',
            self::FailedDelivery => 'bg-orange-100 text-orange-800',
            self::Delivered => 'bg-emerald-100 text-emerald-800',
            self::Returned => 'bg-rose-100 text-rose-800',
            self::Cancelled => 'bg-slate-200 text-slate-700',
        };
    }

    /** @return list<self> */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Pending => [self::PickedUp, self::Cancelled],
            self::PickedUp => [self::AtBranch, self::InTransit],
            self::AtBranch => [self::InTransit, self::OutForDelivery, self::Returned],
            self::InTransit => [self::AtBranch, self::OutForDelivery],
            self::OutForDelivery => [self::Delivered, self::FailedDelivery],
            self::FailedDelivery => [self::OutForDelivery, self::AtBranch, self::Returned],
            self::Delivered, self::Returned, self::Cancelled => [],
        };
    }

    /** Statuses a rider may set from the field. */
    public static function riderStatuses(): array
    {
        return [self::PickedUp, self::OutForDelivery, self::Delivered, self::FailedDelivery];
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->nextStatuses(), true);
    }

    public function isFinal(): bool
    {
        return $this->nextStatuses() === [];
    }

    /** Statuses that count as "active" (in the delivery pipeline). */
    public static function active(): array
    {
        return [self::PickedUp, self::AtBranch, self::InTransit, self::OutForDelivery, self::FailedDelivery];
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
