<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()->load('merchant', 'branch')]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $user->update($request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]));

        if ($user->role === Role::Merchant) {
            $data = $request->validate([
                'business_name' => ['required', 'string', 'max:150'],
                'business_email' => ['nullable', 'email', 'max:150'],
                'business_phone' => ['nullable', 'string', 'max:30'],
                'address' => ['nullable', 'string', 'max:255'],
                'payout_method' => ['required', Rule::in(array_keys(Payout::METHODS))],
                'payout_details' => ['nullable', 'string', 'max:500'],
                'notify_email' => ['boolean'],
            ]);
            $user->merchant->update([
                'business_name' => $data['business_name'],
                'email' => $data['business_email'] ?? null,
                'phone' => $data['business_phone'] ?? null,
                'address' => $data['address'] ?? null,
                'payout_method' => $data['payout_method'],
                'payout_details' => $data['payout_details'] ?? null,
                'notify_email' => $data['notify_email'] ?? false,
            ]);
        }

        return back()->with('success', 'Profile saved.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Password changed.');
    }
}
