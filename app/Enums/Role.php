<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case BranchManager = 'branch_manager';
    case BranchStaff = 'branch_staff';
    case Merchant = 'merchant';
    case MerchantStaff = 'merchant_staff';
    case Rider = 'rider';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::BranchManager => 'Branch Manager',
            self::BranchStaff => 'Branch Staff',
            self::Merchant => 'Merchant',
            self::MerchantStaff => 'Merchant Staff',
            self::Rider => 'Rider',
        };
    }

    public function panel(): string
    {
        return match ($this) {
            self::Admin => 'Admin Panel',
            self::BranchManager, self::BranchStaff => 'Branch Panel',
            self::Merchant => 'Merchant Panel',
            self::MerchantStaff => 'Merchant Staff Panel',
            self::Rider => 'Rider Panel',
        };
    }

    public function isBranch(): bool
    {
        return in_array($this, [self::BranchManager, self::BranchStaff], true);
    }

    public function isMerchant(): bool
    {
        return in_array($this, [self::Merchant, self::MerchantStaff], true);
    }

    /** Roles that run parcel operations (status changes, rider assignment). */
    public function isOperations(): bool
    {
        return $this === self::Admin || $this->isBranch();
    }
}
