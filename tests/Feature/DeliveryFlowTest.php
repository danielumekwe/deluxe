<?php

namespace Tests\Feature;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\Parcel;
use App\Models\ParcelEvent;
use App\Models\Payout;
use App\Models\Setting;
use App\Models\TrackingStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ConfiguresMessaging;
use Tests\TestCase;

class DeliveryFlowTest extends TestCase
{
    use ConfiguresMessaging, RefreshDatabase;

    private Branch $branch;

    private Merchant $merchant;

    private User $admin;

    private User $staff;

    private User $rider;

    private User $owner;

    private User $merchantStaff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableMessaging();
        $this->branch = Branch::create(['name' => 'Central', 'code' => 'CEN']);
        $this->merchant = Merchant::create(['business_name' => 'Shop', 'contact_name' => 'Sam', 'email' => 'shop@test.test', 'branch_id' => $this->branch->id]);
        $this->admin = $this->makeUser(Role::Admin);
        $this->staff = $this->makeUser(Role::BranchStaff, ['branch_id' => $this->branch->id]);
        $this->rider = $this->makeUser(Role::Rider, ['branch_id' => $this->branch->id, 'commission_type' => 'flat', 'commission_value' => 3]);
        $this->owner = $this->makeUser(Role::Merchant, ['merchant_id' => $this->merchant->id]);
        $this->merchantStaff = $this->makeUser(Role::MerchantStaff, ['merchant_id' => $this->merchant->id]);
    }

    private function makeUser(Role $role, array $extra = []): User
    {
        static $n = 0;
        $n++;

        return User::create(['name' => "User {$n}", 'email' => "u{$n}@test.test", 'password' => 'password', 'role' => $role, ...$extra]);
    }

    private function createParcel(array $data = []): Parcel
    {
        $this->actingAs($this->owner)->post('/parcels', [
            'recipient_name' => 'Jane Doe', 'recipient_phone' => '+15550001', 'recipient_email' => 'jane@test.test',
            'recipient_address' => '1 Road', 'category' => 'package', 'weight' => 3, 'cod_amount' => 50, ...$data,
        ])->assertRedirect();

        return Parcel::latest('id')->first();
    }

    private function move(Parcel $parcel, User $by, ParcelStatus $to)
    {
        return $this->actingAs($by)->post("/parcels/{$parcel->tracking_code}/status", ['event' => 'status:'.$to->value]);
    }

    public function test_merchant_creates_parcel_with_weight_based_charge_and_notifies_customer(): void
    {
        $parcel = $this->createParcel();

        // base 5 + (3kg - 1 included) * 1/kg
        $this->assertEquals(7.00, (float) $parcel->delivery_charge);
        $this->assertSame(ParcelStatus::Pending, $parcel->status);
        $this->assertSame($this->branch->id, $parcel->branch_id);
        $this->assertSame(1, $parcel->events()->count());
        $this->assertTrue(NotificationLog::where('parcel_id', $parcel->id)->where('channel', 'sms')->exists());
        $this->assertTrue(NotificationLog::where('parcel_id', $parcel->id)->where('channel', 'email')->exists());
    }

    public function test_full_delivery_lifecycle_records_events_and_commission(): void
    {
        $parcel = $this->createParcel();

        $this->move($parcel, $this->staff, ParcelStatus::OutForDelivery)->assertForbidden(); // skips steps
        $this->move($parcel, $this->staff, ParcelStatus::PickedUp)->assertSessionHas('success');
        $this->move($parcel, $this->staff, ParcelStatus::AtBranch)->assertSessionHas('success');
        $this->move($parcel, $this->staff, ParcelStatus::OutForDelivery)->assertSessionHas('error'); // no rider yet

        $this->actingAs($this->staff)->post("/parcels/{$parcel->tracking_code}/rider", ['rider_id' => $this->rider->id])->assertSessionHas('success');
        $this->move($parcel, $this->staff, ParcelStatus::OutForDelivery)->assertSessionHas('success');
        $this->move($parcel, $this->rider, ParcelStatus::Delivered)->assertSessionHas('success');

        $parcel->refresh();
        $this->assertSame(ParcelStatus::Delivered, $parcel->status);
        $this->assertNotNull($parcel->delivered_at);
        $this->assertEquals(3.00, (float) $parcel->rider_commission);
        $this->assertSame(6, $parcel->events()->count()); // created, picked up, at branch, rider assigned, out, delivered

        // Public page hides the internal "Rider assigned" event.
        $this->get("/track/{$parcel->tracking_code}")->assertOk()->assertSee('Delivered')->assertDontSee('Rider assigned');
    }

    public function test_percent_commission_uses_delivery_charge(): void
    {
        $this->rider->update(['commission_type' => 'percent', 'commission_value' => 50]);
        $parcel = $this->createParcel();
        $parcel->update(['status' => ParcelStatus::OutForDelivery, 'rider_id' => $this->rider->id]);

        $this->move($parcel, $this->rider, ParcelStatus::Delivered);

        $this->assertEquals(3.50, (float) $parcel->fresh()->rider_commission);
    }

    public function test_riders_can_only_set_field_statuses_on_their_parcels(): void
    {
        $parcel = $this->createParcel();
        $parcel->update(['status' => ParcelStatus::PickedUp, 'rider_id' => $this->rider->id]);

        $this->move($parcel, $this->rider, ParcelStatus::AtBranch)->assertForbidden();

        $other = $this->makeUser(Role::Rider, ['branch_id' => $this->branch->id]);
        $this->actingAs($other)->get("/parcels/{$parcel->tracking_code}")->assertForbidden();
    }

    public function test_panels_are_isolated(): void
    {
        $parcel = $this->createParcel();
        $otherBranch = Branch::create(['name' => 'North', 'code' => 'NTH']);
        $otherMerchant = Merchant::create(['business_name' => 'Other', 'contact_name' => 'O', 'branch_id' => $otherBranch->id]);
        $outsiderMerchant = $this->makeUser(Role::Merchant, ['merchant_id' => $otherMerchant->id]);
        $outsiderStaff = $this->makeUser(Role::BranchStaff, ['branch_id' => $otherBranch->id]);

        $this->actingAs($outsiderMerchant)->get("/parcels/{$parcel->tracking_code}")->assertForbidden();
        $this->actingAs($outsiderStaff)->get("/parcels/{$parcel->tracking_code}")->assertForbidden();
        $this->actingAs($outsiderMerchant)->get('/parcels')->assertDontSee($parcel->tracking_code);
        $this->actingAs($this->merchantStaff)->get("/parcels/{$parcel->tracking_code}")->assertOk();

        $this->actingAs($this->merchantStaff)->get('/payouts')->assertForbidden();
        $this->actingAs($this->owner)->get('/admin/settings')->assertForbidden();
        $this->actingAs($this->staff)->post('/payouts', ['type' => 'rider', 'ids' => [$this->rider->id]])->assertForbidden();
        $this->actingAs($this->owner)->post("/parcels/{$parcel->tracking_code}/status", ['event' => 'status:picked_up'])->assertForbidden();
    }

    public function test_merchant_can_edit_and_cancel_only_while_pending(): void
    {
        $parcel = $this->createParcel();
        $this->actingAs($this->owner)->get("/parcels/{$parcel->tracking_code}/edit")->assertOk();

        $this->move($parcel, $this->staff, ParcelStatus::PickedUp);
        $this->actingAs($this->owner)->get("/parcels/{$parcel->tracking_code}/edit")->assertForbidden();
        $this->actingAs($this->owner)->post("/parcels/{$parcel->tracking_code}/cancel")->assertForbidden();
    }

    public function test_merchant_and_rider_payouts(): void
    {
        foreach ([[50, 3], [20, 1]] as [$cod, $weight]) {
            $p = $this->createParcel(['cod_amount' => $cod, 'weight' => $weight]);
            $p->update(['status' => ParcelStatus::OutForDelivery, 'rider_id' => $this->rider->id]);
            $this->move($p, $this->rider, ParcelStatus::Delivered);
        }
        // (50 - 7) + (20 - 5)
        $this->assertEquals(58.00, $this->merchant->unpaidBalance());

        $this->actingAs($this->admin)->post('/payouts', ['type' => 'merchant', 'ids' => [$this->merchant->id]])->assertSessionHas('success');
        $payout = Payout::where('type', 'merchant')->firstOrFail();
        $this->assertEquals(58.00, (float) $payout->amount);
        $this->assertSame(2, $payout->parcel_count);
        $this->assertEquals(0.0, $this->merchant->unpaidBalance());

        // Cancel releases parcels; recreate and pay.
        $this->actingAs($this->admin)->delete("/payouts/{$payout->id}")->assertRedirect();
        $this->assertEquals(58.00, $this->merchant->unpaidBalance());

        $this->actingAs($this->admin)->post('/payouts', ['type' => 'merchant', 'ids' => [$this->merchant->id], 'mark_paid' => 1]);
        $this->assertSame('paid', Payout::where('type', 'merchant')->first()->status);

        $this->actingAs($this->admin)->post('/payouts', ['type' => 'rider', 'ids' => [$this->rider->id]]);
        $riderPayout = Payout::where('type', 'rider')->firstOrFail();
        $this->assertEquals(6.00, (float) $riderPayout->amount);

        $this->actingAs($this->admin)->post("/payouts/{$riderPayout->id}/paid", ['method' => 'cash', 'transaction_ref' => 'R1'])->assertSessionHas('success');
        $this->assertSame('paid', $riderPayout->fresh()->status);
        $this->actingAs($this->rider)->get("/payouts/{$riderPayout->id}")->assertOk();
        $this->actingAs($this->owner)->get("/payouts/{$riderPayout->id}")->assertForbidden();
    }

    public function test_csv_import_creates_parcels_or_rejects_whole_file(): void
    {
        $good = "recipient_name,recipient_phone,recipient_address,weight,cod_amount\nAnn,+1555,1 St,2,10\nBob,+1556,2 St,,\n";
        $this->actingAs($this->owner)->post('/parcels/import', ['file' => UploadedFile::fake()->createWithContent('p.csv', $good)])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame(2, Parcel::count());

        $bad = "recipient_name,recipient_phone,recipient_address\nCat,+1557,3 St\n,,\n Dan,,4 St\n";
        $this->actingAs($this->owner)->post('/parcels/import', ['file' => UploadedFile::fake()->createWithContent('p.csv', $bad)])
            ->assertSessionHas('import_errors');
        $this->assertSame(2, Parcel::count());
    }

    public function test_bulk_assign_and_status_skip_invalid_parcels(): void
    {
        $a = $this->createParcel();
        $b = $this->createParcel();
        $b->update(['status' => ParcelStatus::Cancelled]);

        $this->actingAs($this->staff)->post('/parcels/bulk', ['ids' => [$a->id, $b->id], 'action' => 'assign', 'rider_id' => $this->rider->id])
            ->assertSessionHas('success');
        $this->assertSame($this->rider->id, $a->fresh()->rider_id);
        $this->assertNull($b->fresh()->rider_id);

        $this->actingAs($this->staff)->post('/parcels/bulk', ['ids' => [$a->id, $b->id], 'action' => 'status', 'event' => 'status:picked_up']);
        $this->assertSame(ParcelStatus::PickedUp, $a->fresh()->status);
        $this->assertSame(ParcelStatus::Cancelled, $b->fresh()->status);
    }

    public function test_notification_templates_control_channels_and_recipients(): void
    {
        NotificationTemplate::forEvent('delivered')->update(['sms_enabled' => false, 'recipients' => 'both']);
        $parcel = $this->createParcel();
        NotificationLog::query()->delete();

        $parcel->update(['status' => ParcelStatus::OutForDelivery, 'rider_id' => $this->rider->id]);
        $this->move($parcel, $this->rider, ParcelStatus::Delivered);
        $this->assertSame(0, NotificationLog::where('event', 'delivered')->where('channel', 'sms')->count());
        // receiver + merchant emails
        $this->assertEqualsCanonicalizing(['jane@test.test', 'shop@test.test'], NotificationLog::where('event', 'delivered')->where('channel', 'email')->pluck('recipient')->all());

        // Globally disabled SMS sends nothing, whatever the template says.
        Setting::set(['sms_enabled' => '0']);
        $other = $this->createParcel();
        $this->assertSame(0, NotificationLog::where('parcel_id', $other->id)->where('channel', 'sms')->count());
    }

    public function test_inactive_users_cannot_sign_in(): void
    {
        $this->owner->update(['is_active' => false]);
        $this->post('/login', ['email' => $this->owner->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $this->staff->email, 'password' => 'password'])->assertRedirect('/dashboard');
    }

    private function event(Parcel $parcel, User $by, array $data)
    {
        return $this->actingAs($by)->post("/parcels/{$parcel->tracking_code}/status", $data);
    }

    public function test_custom_tracking_update_keeps_status_and_shows_publicly(): void
    {
        $parcel = $this->createParcel();
        $this->move($parcel, $this->staff, ParcelStatus::PickedUp);
        $customs = TrackingStatus::where('name', 'Held at customs')->firstOrFail();
        $internal = TrackingStatus::where('is_public', false)->firstOrFail();
        NotificationLog::query()->delete();

        $this->event($parcel, $this->staff, ['event' => 'update:'.$customs->id, 'location' => 'Port Ellis'])->assertSessionHas('success');
        $this->event($parcel, $this->staff, ['event' => 'update:'.$internal->id])->assertSessionHas('success');

        $parcel->refresh();
        $this->assertSame(ParcelStatus::PickedUp, $parcel->status);
        $this->assertTrue($parcel->events()->where('title', 'Held at customs')->where('location', 'Port Ellis')->where('is_public', true)->exists());
        $this->assertTrue(NotificationLog::where('channel', 'sms')->where('message', 'like', '%Held at customs%')->exists());

        $this->flushSession();
        $this->get("/track/{$parcel->tracking_code}")->assertSee('Held at customs')->assertSee('Port Ellis')->assertDontSee($internal->name);
    }

    public function test_staff_can_type_their_own_update_but_riders_cannot(): void
    {
        $parcel = $this->createParcel();
        $parcel->update(['rider_id' => $this->rider->id]);

        $this->event($parcel, $this->staff, ['event' => 'other'])->assertSessionHasErrors('custom_title');
        $this->event($parcel, $this->staff, ['event' => 'other', 'custom_title' => 'Awaiting import permit', 'is_public' => '0'])->assertSessionHas('success');
        $this->assertDatabaseHas('parcel_events', ['parcel_id' => $parcel->id, 'title' => 'Awaiting import permit', 'is_public' => false]);
        $this->flushSession();
        $this->get("/track/{$parcel->tracking_code}")->assertOk()->assertDontSee('Awaiting import permit');

        $this->event($parcel, $this->rider, ['event' => 'other', 'custom_title' => 'x'])->assertForbidden();
        $riderOk = TrackingStatus::where('rider_can_use', true)->first();
        $staffOnly = TrackingStatus::where('rider_can_use', false)->first();
        $this->event($parcel, $this->rider, ['event' => 'update:'.$riderOk->id])->assertSessionHas('success');
        $this->event($parcel, $this->rider, ['event' => 'update:'.$staffOnly->id])->assertNotFound();
        $this->event($parcel, $this->owner, ['event' => 'update:'.$riderOk->id])->assertForbidden();
    }

    public function test_admin_can_correct_status_but_not_undo_a_paid_out_delivery(): void
    {
        $parcel = $this->createParcel();
        $parcel->update(['rider_id' => $this->rider->id]);

        $this->event($parcel, $this->staff, ['event' => 'override:delivered'])->assertForbidden();

        $this->event($parcel, $this->admin, ['event' => 'override:delivered'])->assertSessionHas('success');
        $parcel->refresh();
        $this->assertSame(ParcelStatus::Delivered, $parcel->status);
        $this->assertEquals(3.00, (float) $parcel->rider_commission);
        $this->assertTrue($parcel->events()->where('title', 'like', 'Status corrected%')->where('is_public', false)->exists());

        $this->event($parcel, $this->admin, ['event' => 'override:out_for_delivery'])->assertSessionHas('success');
        $parcel->refresh();
        $this->assertNull($parcel->delivered_at);
        $this->assertNull($parcel->rider_commission);

        $this->event($parcel, $this->admin, ['event' => 'override:delivered']);
        $this->actingAs($this->admin)->post('/payouts', ['type' => 'merchant', 'ids' => [$this->merchant->id]]);
        $this->event($parcel, $this->admin, ['event' => 'override:returned'])->assertSessionHas('error');
        $this->assertSame(ParcelStatus::Delivered, $parcel->fresh()->status);
    }

    public function test_bulk_custom_update_and_admin_page(): void
    {
        $a = $this->createParcel();
        $b = $this->createParcel();
        $status = TrackingStatus::where('name', 'Delayed by weather')->firstOrFail();

        $this->actingAs($this->staff)->post('/parcels/bulk', ['ids' => [$a->id, $b->id], 'action' => 'status', 'event' => 'update:'.$status->id])
            ->assertSessionHas('success');
        $this->assertSame(2, ParcelEvent::where('title', 'Delayed by weather')->count());

        $this->actingAs($this->admin)->get('/admin/tracking-statuses')->assertOk()->assertSee('Delayed by weather');
        $this->actingAs($this->admin)->post('/admin/tracking-statuses', ['name' => 'Awaiting pickup slot', 'is_public' => 1, 'notify_customer' => 0, 'rider_can_use' => 1, 'is_active' => 1])->assertSessionHas('success');
        $this->actingAs($this->admin)->post('/admin/tracking-statuses', ['name' => 'Awaiting pickup slot'])->assertSessionHasErrors('name');
        $this->actingAs($this->staff)->get('/admin/tracking-statuses')->assertForbidden();
    }
}
