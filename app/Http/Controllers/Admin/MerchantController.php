<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class MerchantController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.merchants.index', [
            'merchants' => Merchant::with('branch')
                ->withCount(['parcels', 'parcels as active_count' => fn ($q) => $q->whereIn('status', ParcelStatus::active())])
                ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('business_name', 'like', "%{$t}%")->orWhere('contact_name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
                ->orderBy('business_name')->paginate(25)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.merchants.form', ['merchant' => new Merchant(['is_active' => true, 'notify_email' => true, 'payout_method' => 'bank']), 'branches' => $this->branches()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $account = $request->validate([
            'login_email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'login_password' => ['required', Password::min(8)],
        ]);

        $merchant = DB::transaction(function () use ($data, $account) {
            $merchant = Merchant::create($data);
            User::create([
                'name' => $merchant->contact_name,
                'email' => $account['login_email'],
                'phone' => $merchant->phone,
                'password' => $account['login_password'],
                'role' => Role::Merchant,
                'merchant_id' => $merchant->id,
            ]);

            return $merchant;
        });

        return redirect()->route('admin.merchants.show', $merchant)->with('success', 'Merchant created with a login for '.$account['login_email'].'.');
    }

    public function show(Merchant $merchant)
    {
        $parcels = $merchant->parcels();

        return view('admin.merchants.show', [
            'merchant' => $merchant->load(['branch', 'users']),
            'stats' => [
                'Total parcels' => $merchant->parcels()->count(),
                'Active' => $merchant->parcels()->whereIn('status', ParcelStatus::active())->count(),
                'Delivered' => $merchant->parcels()->where('status', ParcelStatus::Delivered)->count(),
                'Returned' => $merchant->parcels()->where('status', ParcelStatus::Returned)->count(),
            ],
            'unpaid' => $merchant->unpaidBalance(),
            'recent' => $merchant->parcels()->latest()->limit(10)->get(),
            'payouts' => $merchant->payouts()->latest()->limit(10)->get(),
        ]);
    }

    public function edit(Merchant $merchant)
    {
        return view('admin.merchants.form', ['merchant' => $merchant, 'branches' => $this->branches()]);
    }

    public function update(Request $request, Merchant $merchant)
    {
        $merchant->update($this->validated($request));

        return redirect()->route('admin.merchants.show', $merchant)->with('success', 'Merchant updated.');
    }

    public function destroy(Merchant $merchant)
    {
        if ($merchant->parcels()->exists()) {
            $merchant->update(['is_active' => false]);

            return back()->with('success', 'Merchant has parcels, so the account was deactivated instead of deleted.');
        }
        $merchant->delete();

        return redirect()->route('admin.merchants.index')->with('success', 'Merchant deleted.');
    }

    private function branches()
    {
        return Branch::where('is_active', true)->orderBy('name')->pluck('name', 'id');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'delivery_charge' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'payout_method' => ['required', Rule::in(array_keys(Payout::METHODS))],
            'payout_details' => ['nullable', 'string', 'max:500'],
            'notify_email' => ['boolean'],
            'is_active' => ['boolean'],
        ]);
    }
}
