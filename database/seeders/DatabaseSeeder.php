<?php

namespace Database\Seeders;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Models\Branch;
use App\Models\Inquiry;
use App\Models\Merchant;
use App\Models\Parcel;
use App\Models\Setting;
use App\Models\User;
use App\Services\ParcelService;
use App\Services\PayoutService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(ParcelService $parcels, PayoutService $payouts): void
    {
        fake()->seed(42);
        // Silence notifications while generating history.
        Setting::set(['notify_statuses' => []]);

        $admin = $this->user('Ada Admin', 'admin@delix.test', Role::Admin);

        $branches = collect([
            ['Central Hub', 'CEN', 'Metro City'],
            ['Northside', 'NTH', 'Northbridge'],
            ['Harbour Point', 'HBR', 'Port Ellis'],
        ])->map(fn ($b) => Branch::create(['name' => $b[0], 'code' => $b[1], 'city' => $b[2], 'address' => fake()->streetAddress().', '.$b[2], 'phone' => fake()->numerify('+1 555 01##')]));

        $riders = collect();
        foreach ($branches as $i => $branch) {
            $slug = strtolower($branch->code);
            $this->user(fake()->name(), $i === 0 ? 'manager@delix.test' : "manager.{$slug}@delix.test", Role::BranchManager, ['branch_id' => $branch->id]);
            $this->user(fake()->name(), $i === 0 ? 'staff@delix.test' : "staff.{$slug}@delix.test", Role::BranchStaff, ['branch_id' => $branch->id]);
            foreach (range(1, 3) as $n) {
                $riders->push($this->user(fake()->name(), $i === 0 && $n === 1 ? 'rider@delix.test' : "rider{$n}.{$slug}@delix.test", Role::Rider, [
                    'branch_id' => $branch->id,
                    'commission_type' => $n === 3 ? 'percent' : null,
                    'commission_value' => $n === 3 ? 30 : null,
                ]));
            }
        }

        $merchants = collect([
            ['Bloom & Co Florist', 'mobile_money'],
            ['Pixel Gadgets', 'bank'],
            ['Urban Threads', 'bank'],
            ['Green Basket Grocers', 'mobile_money'],
            ['Paperleaf Books', 'bank'],
        ])->map(function ($m, $i) use ($branches) {
            $merchant = Merchant::create([
                'business_name' => $m[0],
                'contact_name' => fake()->name(),
                'email' => 'orders@'.str($m[0])->before(' ')->lower().'.test',
                'phone' => fake()->numerify('+1 555 02##'),
                'address' => fake()->streetAddress().', '.$branches[$i % 3]->city,
                'branch_id' => $branches[$i % 3]->id,
                'delivery_charge' => $i === 1 ? 4.50 : null,
                'payout_method' => $m[1],
                'payout_details' => $m[1] === 'bank' ? 'First Metro Bank · Acct ****'.fake()->numerify('####') : 'Mobile wallet '.fake()->numerify('+1 555 03##'),
            ]);
            $this->user($merchant->contact_name, $i === 0 ? 'merchant@delix.test' : 'owner@'.str($m[0])->before(' ')->lower().'.test', Role::Merchant, ['merchant_id' => $merchant->id]);
            $this->user(fake()->name(), $i === 0 ? 'merchantstaff@delix.test' : 'staff@'.str($m[0])->before(' ')->lower().'.test', Role::MerchantStaff, ['merchant_id' => $merchant->id]);

            return $merchant;
        });

        // 60 days of parcel history.
        $realNow = now()->copy();
        foreach (range(1, 180) as $n) {
            $merchant = $merchants->random();
            $start = $n > 150
                ? $realNow->copy()->subMinutes(random_int(30, 60 * 40))
                : $realNow->copy()->subDays(random_int(2, 59))->setTime(random_int(8, 16), random_int(0, 59));
            Carbon::setTestNow($start);

            $creator = $merchant->users()->inRandomOrder()->first();
            $parcel = $parcels->create($merchant, [
                'merchant_reference' => 'ORD-'.fake()->unique()->numerify('#####'),
                'recipient_name' => fake()->name(),
                'recipient_phone' => fake()->numerify('+1 555 1#####'),
                'recipient_email' => random_int(0, 2) ? fake()->safeEmail() : null,
                'recipient_address' => fake()->streetAddress(),
                'recipient_city' => $merchant->branch->city,
                'category' => array_rand(Parcel::CATEGORIES),
                'weight' => fake()->randomFloat(1, 0.2, 6),
                'description' => fake()->randomElement(['Gift box', 'Phone accessories', 'Two shirts', 'Hardcover books', 'Weekly produce box', 'Documents']),
                'cod_amount' => random_int(0, 4) ? fake()->randomFloat(0, 15, 250) : 0,
            ], $creator);

            $branchUsers = User::where('branch_id', $parcel->branch_id)->whereIn('role', [Role::BranchManager, Role::BranchStaff])->get();
            $rider = $riders->where('branch_id', $parcel->branch_id)->random();

            $path = $this->pathFor();
            $t = $start->copy();

            foreach ($path as $status) {
                $t = $t->copy()->addHours(random_int(2, 14));
                if ($t->greaterThan($realNow)) {
                    break;
                }
                Carbon::setTestNow($t);
                if ($status === ParcelStatus::PickedUp && ! $parcel->rider_id) {
                    $parcels->assignRider($parcel, $rider, $branchUsers->random());
                }
                $by = in_array($status, ParcelStatus::riderStatuses(), true) ? $rider : $branchUsers->random();
                $parcels->transition($parcel, $status, $by, $parcel->branch->name, $status === ParcelStatus::FailedDelivery ? 'Recipient unavailable' : null);
            }
        }

        // Payouts: settle older balances, leave recent ones open.
        Carbon::setTestNow($realNow->copy()->subDays(14));
        foreach ($merchants->take(3) as $merchant) {
            $payout = $payouts->createMerchantPayout($merchant, $admin, 'Bi-weekly settlement');
            $payouts->markPaid($payout, $admin, null, 'TXN'.fake()->numerify('########'));
        }
        foreach ($riders->take(5) as $rider) {
            if ($rider->unpaidCommission() > 0) {
                $payout = $payouts->createRiderPayout($rider, $admin);
                $payouts->markPaid($payout, $admin, 'cash');
            }
        }
        Carbon::setTestNow($realNow->copy()->subDay());
        $payouts->createMerchantPayout($merchants[3], $admin, 'Awaiting bank confirmation');
        Carbon::setTestNow();

        Inquiry::create(['name' => 'Jordan Lee', 'email' => 'jordan@example.com', 'subject' => 'Become a merchant', 'message' => 'We ship about 200 orders a month. What rates can you offer?']);
        Inquiry::create(['name' => 'Sam Rivera', 'email' => 'sam@example.com', 'phone' => '+1 555 0199', 'subject' => 'Delivery question', 'message' => 'Can I change my delivery address after the parcel ships?']);

        Setting::query()->where('key', 'notify_statuses')->delete();
        Setting::set([]);
    }

    /** @return list<ParcelStatus> */
    private function pathFor(): array
    {
        $roll = random_int(1, 100);
        $base = [ParcelStatus::PickedUp, ParcelStatus::AtBranch, ParcelStatus::InTransit, ParcelStatus::OutForDelivery];

        return match (true) {
            $roll <= 4 => [ParcelStatus::Cancelled],
            $roll <= 10 => [...$base, ParcelStatus::FailedDelivery, ParcelStatus::AtBranch, ParcelStatus::Returned],
            $roll <= 18 => [...$base, ParcelStatus::FailedDelivery, ParcelStatus::OutForDelivery, ParcelStatus::Delivered],
            default => [...$base, ParcelStatus::Delivered],
        };
    }

    private function user(string $name, string $email, Role $role, array $extra = []): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'phone' => fake()->numerify('+1 555 04##'),
            'password' => self::PASSWORD,
            'role' => $role,
            'email_verified_at' => now(),
            ...$extra,
        ]);
    }
}
