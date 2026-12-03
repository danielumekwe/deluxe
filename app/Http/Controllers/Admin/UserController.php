<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Licensing\Licensing;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $role = Role::tryFrom((string) $request->query('role'));

        return view('admin.users.index', [
            'users' => User::with(['branch', 'merchant'])->withCount('riderParcels')
                ->when($role, fn ($q) => $q->where('role', $role))
                ->when($request->query('branch_id'), fn ($q, $b) => $q->where('branch_id', $b))
                ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
                ->orderBy('name')->paginate(30)->withQueryString(),
            'branches' => Branch::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(Request $request)
    {
        return view('users.form', $this->formData(new User(['is_active' => true, 'role' => $request->query('role', Role::Rider->value)])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if (Licensing::isStaffRole($data['role']) && ($limit = Licensing::current()->staffLimitError())) {
            return back()->withInput()->with('error', $limit);
        }
        User::create($data);

        return redirect()->route('admin.users.index')->with('success', 'Account created.');
    }

    public function edit(User $user)
    {
        return view('users.form', $this->formData($user));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($user->is($request->user()) && ($data['role'] !== Role::Admin->value || ! $data['is_active'])) {
            return back()->with('error', 'You cannot remove your own admin access.');
        }
        if (! Licensing::isStaffRole($user->role) && Licensing::isStaffRole($data['role']) && ($limit = Licensing::current()->staffLimitError())) {
            return back()->withInput()->with('error', $limit);
        }
        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', "{$user->name} updated.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'You cannot delete your own account.');
        if ($user->riderParcels()->exists()) {
            $user->update(['is_active' => false]);

            return back()->with('success', "{$user->name} has delivery history, so the account was deactivated.");
        }
        $user->delete();

        return back()->with('success', 'Account deleted.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
            'branch_id' => ['nullable', 'exists:branches,id', Rule::requiredIf(in_array($request->input('role'), ['branch_manager', 'branch_staff', 'rider'], true))],
            'merchant_id' => ['nullable', 'exists:merchants,id', Rule::requiredIf(in_array($request->input('role'), ['merchant', 'merchant_staff'], true))],
            'commission_type' => ['nullable', Rule::in(['flat', 'percent'])],
            'commission_value' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'is_active' => ['boolean'],
        ]);

        $role = Role::from($data['role']);
        if (! ($role->isBranch() || $role === Role::Rider)) {
            $data['branch_id'] = null;
        }
        if (! $role->isMerchant()) {
            $data['merchant_id'] = null;
        }
        if ($role !== Role::Rider) {
            $data['commission_type'] = $data['commission_value'] = null;
        }

        return $data;
    }

    private function formData(User $user): array
    {
        return [
            'member' => $user,
            'roles' => collect(Role::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all(),
            'action' => $user->exists ? route('admin.users.update', $user) : route('admin.users.store'),
            'back' => route('admin.users.index'),
            'branches' => Branch::orderBy('name')->pluck('name', 'id'),
            'merchants' => Merchant::orderBy('business_name')->pluck('business_name', 'id'),
        ];
    }
}
