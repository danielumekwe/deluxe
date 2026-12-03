<?php

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\Parcel;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_render(): void
    {
        $parcel = Parcel::first();
        foreach (['/', '/about', '/services', '/services/air-freight', '/services/sea-freight', '/services/warehousing', '/services/land-freight', '/contact', '/login', '/track', '/track/'.$parcel->tracking_code, '/track/NOPE'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_unknown_service_is_404_and_contact_form_saves_inquiry(): void
    {
        $this->get('/services/space-freight')->assertNotFound();
        $this->from('/contact')->post('/contact', ['name' => 'A', 'email' => 'a@b.test', 'subject' => 'Sea Freight', 'message' => 'Quote please'])
            ->assertRedirect('/contact')->assertSessionHas('success');
        $this->assertDatabaseHas('inquiries', ['subject' => 'Sea Freight']);
    }

    public static function roles(): array
    {
        return [
            'admin' => ['admin@delix.test'],
            'manager' => ['manager@delix.test'],
            'staff' => ['staff@delix.test'],
            'merchant' => ['merchant@delix.test'],
            'merchant staff' => ['merchantstaff@delix.test'],
            'rider' => ['rider@delix.test'],
        ];
    }

    #[DataProvider('roles')]
    public function test_every_panel_page_renders(string $email): void
    {
        $user = User::where('email', $email)->firstOrFail();
        $this->actingAs($user);

        $urls = ['/dashboard', '/profile', '/parcels', '/parcels?status=active', '/parcels/export'];
        $parcel = Parcel::visibleTo($user)->first();
        if ($parcel) {
            $urls[] = '/parcels/'.$parcel->tracking_code;
            $urls[] = '/parcels/'.$parcel->tracking_code.'/label';
        }
        if ($user->can('create', Parcel::class)) {
            array_push($urls, '/parcels/create', '/parcels/import', '/parcels/import/template');
        }
        if (in_array($user->role->value, ['merchant', 'rider', 'admin', 'branch_manager', 'branch_staff'])) {
            $urls[] = '/payouts';
            if ($payout = Payout::visibleTo($user)->first()) {
                $urls[] = '/payouts/'.$payout->id;
            }
        }
        if ($user->role->isOperations()) {
            $urls[] = '/payouts/balances';
        }
        if (in_array($user->role->value, ['merchant', 'branch_manager'])) {
            array_push($urls, '/team', '/team/create');
        }
        if ($user->isAdmin()) {
            $m = Merchant::first();
            array_push($urls, '/admin/branches', '/admin/branches/create', '/admin/branches/1/edit',
                '/admin/merchants', '/admin/merchants/create', '/admin/merchants/'.$m->id, '/admin/merchants/'.$m->id.'/edit',
                '/admin/users', '/admin/users/create', '/admin/users/2/edit', '/admin/reports', '/admin/reports?export=csv',
                '/admin/settings', '/admin/communication/email', '/admin/communication/sms', '/admin/communication/whatsapp',
                '/admin/communication/chat', '/admin/communication/chat/settings', '/admin/communication/templates',
                '/admin/communication/templates/delivered', '/admin/communication/logs', '/admin/communication/logs?channel=sms&status=failed&from=2026-01-01', '/admin/inquiries', '/parcels/'.Parcel::where('status', 'pending')->value('tracking_code').'/edit');
        }

        foreach ($urls as $url) {
            $res = $this->get($url);
            $code = $res->baseResponse->getStatusCode();
            if ($code !== 200) {
                $this->fail("{$email} {$url}: {$code} ".substr(strip_tags((string) $res->baseResponse->getContent()), 0, 400));
            }
            $this->assertTrue(true);
        }
    }
}
