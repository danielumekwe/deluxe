<?php

namespace App\Services;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Models\Merchant;
use App\Models\Parcel;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PayoutService
{
    /** Merchants with delivered parcels not yet paid out. */
    public function merchantBalances(): Collection
    {
        return Merchant::query()
            ->select('merchants.*')
            ->selectSub($this->unpaidMerchant()->selectRaw('COUNT(*)')->whereColumn('merchant_id', 'merchants.id'), 'unpaid_count')
            ->selectSub($this->unpaidMerchant()->selectRaw('COALESCE(SUM(cod_amount - delivery_charge),0)')->whereColumn('merchant_id', 'merchants.id'), 'unpaid_amount')
            ->orderBy('business_name')
            ->get()
            ->filter(fn ($m) => $m->unpaid_count > 0);
    }

    /** Riders with delivered commission not yet paid out. */
    public function riderBalances(?int $branchId = null): Collection
    {
        return User::query()
            ->where('role', Role::Rider)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->select('users.*')
            ->selectSub($this->unpaidRider()->selectRaw('COUNT(*)')->whereColumn('rider_id', 'users.id'), 'unpaid_count')
            ->selectSub($this->unpaidRider()->selectRaw('COALESCE(SUM(rider_commission),0)')->whereColumn('rider_id', 'users.id'), 'unpaid_amount')
            ->with('branch')
            ->orderBy('name')
            ->get()
            ->filter(fn ($r) => $r->unpaid_count > 0);
    }

    public function createMerchantPayout(Merchant $merchant, User $by, ?string $note = null): Payout
    {
        return DB::transaction(function () use ($merchant, $by, $note) {
            $parcels = $merchant->unpaidParcels()->lockForUpdate()->get();
            if ($parcels->isEmpty()) {
                throw new InvalidArgumentException("{$merchant->business_name} has no unpaid deliveries.");
            }

            $payout = Payout::create([
                'reference' => Payout::generateReference('merchant'),
                'type' => 'merchant',
                'merchant_id' => $merchant->id,
                'amount' => $parcels->sum(fn (Parcel $p) => $p->merchantNet()),
                'parcel_count' => $parcels->count(),
                'method' => $merchant->payout_method,
                'note' => $note,
                'created_by' => $by->id,
            ]);

            Parcel::whereIn('id', $parcels->pluck('id'))->update(['merchant_payout_id' => $payout->id]);

            return $payout;
        });
    }

    public function createRiderPayout(User $rider, User $by, ?string $note = null): Payout
    {
        return DB::transaction(function () use ($rider, $by, $note) {
            $parcels = $this->unpaidRider()->where('rider_id', $rider->id)->lockForUpdate()->get();
            if ($parcels->isEmpty()) {
                throw new InvalidArgumentException("{$rider->name} has no unpaid commission.");
            }

            $payout = Payout::create([
                'reference' => Payout::generateReference('rider'),
                'type' => 'rider',
                'rider_id' => $rider->id,
                'amount' => $parcels->sum('rider_commission'),
                'parcel_count' => $parcels->count(),
                'method' => 'cash',
                'note' => $note,
                'created_by' => $by->id,
            ]);

            Parcel::whereIn('id', $parcels->pluck('id'))->update(['rider_payout_id' => $payout->id]);

            return $payout;
        });
    }

    public function markPaid(Payout $payout, User $by, ?string $method = null, ?string $transactionRef = null): void
    {
        if ($payout->status === 'paid') {
            throw new InvalidArgumentException("Payout {$payout->reference} is already paid.");
        }

        $payout->update([
            'status' => 'paid',
            'method' => $method ?: $payout->method,
            'transaction_ref' => $transactionRef,
            'paid_by' => $by->id,
            'paid_at' => now(),
        ]);
    }

    /** Cancel a pending payout and release its parcels back to the unpaid balance. */
    public function cancel(Payout $payout): void
    {
        if ($payout->status !== 'pending') {
            throw new InvalidArgumentException('Only pending payouts can be cancelled.');
        }

        DB::transaction(function () use ($payout) {
            $column = $payout->type === 'merchant' ? 'merchant_payout_id' : 'rider_payout_id';
            Parcel::where($column, $payout->id)->update([$column => null]);
            $payout->delete();
        });
    }

    private function unpaidMerchant()
    {
        return Parcel::query()->where('status', ParcelStatus::Delivered)->whereNull('merchant_payout_id')->where('delivered_at', '<=', now());
    }

    private function unpaidRider()
    {
        return Parcel::query()->where('status', ParcelStatus::Delivered)->whereNull('rider_payout_id')->where('delivered_at', '<=', now());
    }
}
