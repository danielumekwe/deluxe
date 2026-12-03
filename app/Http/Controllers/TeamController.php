<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Licensing\Licensing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Branch managers manage their staff and riders; merchant owners manage their staff. */
class TeamController extends Controller
{
    public function index(Request $request)
    {
        $members = $this->scope($request->user())->with('branch')->withCount('riderParcels')->orderBy('role')->orderBy('name')->get();

        return view('team.index', ['members' => $members, 'roles' => $this->roles($request->user())]);
    }

    public function create(Request $request)
    {
        return view('users.form', $this->formData($request->user(), new User(['is_active' => true, 'role' => array_key_first($this->roles($request->user()))])));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validated($request);
        if (Licensing::isStaffRole($data['role'] ?? null) && ($limit = Licensing::current()->staffLimitError())) {
            return back()->withInput()->with('error', $limit);
        }
        User::create([
            ...$data,
            'branch_id' => $user->branch_id,
            'merchant_id' => $user->merchant_id,
        ]);

        return redirect()->route('team.index')->with('success', "{$data['name']} added.");
    }

    public function edit(Request $request, User $member)
    {
        $this->authorizeMember($request->user(), $member);

        return view('users.form', $this->formData($request->user(), $member));
    }

    public function update(Request $request, User $member)
    {
        $this->authorizeMember($request->user(), $member);
        $data = $this->validated($request, $member);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $member->update($data);

        return redirect()->route('team.index')->with('success', "{$member->name} updated.");
    }

    public function destroy(Request $request, User $member)
    {
        $this->authorizeMember($request->user(), $member);
        if ($member->riderParcels()->exists()) {
            $member->update(['is_active' => false]);

            return back()->with('success', "{$member->name} has delivery history, so the account was deactivated instead of deleted.");
        }
        $member->delete();

        return back()->with('success', 'Team member removed.');
    }

    private function scope(User $user)
    {
        return User::query()
            ->whereIn('role', array_keys($this->roles($user)))
            ->when($user->role === Role::BranchManager, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->role === Role::Merchant, fn ($q) => $q->where('merchant_id', $user->merchant_id));
    }

    private function roles(User $user): array
    {
        $roles = $user->role === Role::BranchManager ? [Role::Rider, Role::BranchStaff] : [Role::MerchantStaff];

        return collect($roles)->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])->all();
    }

    private function authorizeMember(User $user, User $member): void
    {
        abort_unless($this->scope($user)->whereKey($member->id)->exists(), 403);
    }

    private function validated(Request $request, ?User $member = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($member)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys($this->roles($request->user())))],
            'password' => [$member ? 'nullable' : 'required', Password::min(8)],
            'commission_type' => ['nullable', Rule::in(['flat', 'percent'])],
            'commission_value' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'is_active' => ['boolean'],
        ]);
        if ($data['role'] !== Role::Rider->value) {
            $data['commission_type'] = $data['commission_value'] = null;
        }

        return $data;
    }

    private function formData(User $user, User $member): array
    {
        return [
            'member' => $member,
            'roles' => $this->roles($user),
            'action' => $member->exists ? route('team.update', $member) : route('team.store'),
            'back' => route('team.index'),
            'branches' => collect(),
            'merchants' => collect(),
        ];
    }
}
