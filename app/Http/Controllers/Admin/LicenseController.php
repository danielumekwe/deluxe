<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Licensing\Licensing;
use App\Models\Branch;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LicenseController extends Controller
{
    public function show(Request $request): View
    {
        $licensing = Licensing::current();
        $key = Setting::secret('license_key');

        return view('admin.license', [
            'state' => $licensing->state($request->getHost()),
            'keyMasked' => $key ? substr($key, 0, 4).str_repeat('•', 5).'-•••••-•••••-'.substr($key, -5) : null,
            'lastCheck' => Setting::get('license_last_check_at'),
            'lastError' => Setting::get('license_last_error'),
            'usage' => ['staff' => [Licensing::staffUserCount(), $licensing->maxStaffUsers()], 'branches' => [Branch::count(), $licensing->maxBranches()]],
            'version' => Licensing::VERSION,
            'server' => parse_url($licensing->authority()->serverUrl, PHP_URL_HOST),
        ]);
    }

    public function check(): RedirectResponse
    {
        $result = Licensing::current()->check();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function deactivate(Request $request): RedirectResponse
    {
        $request->validate(['confirm' => ['required', 'in:DEACTIVATE']], ['confirm.in' => 'Type DEACTIVATE to confirm.']);
        $result = Licensing::current()->deactivate();

        return $result['ok']
            ? redirect()->route('install')->with('success', $result['message'].' You can now install with this code on another domain.')
            : back()->with('error', $result['message']);
    }
}
