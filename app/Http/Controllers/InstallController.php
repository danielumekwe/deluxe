<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Licensing\Licensing;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** First-run setup: database → installation code → first administrator. Also the lock screen. */
class InstallController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $state = Licensing::current()->state($request->getHost());

        if ($state->status === 'no_database') {
            return view('install', ['step' => 'database', 'state' => $state]);
        }
        if ($state->usable() && ! $this->hasAdmin()) {
            return view('install', ['step' => 'admin', 'state' => $state]);
        }
        if ($state->usable()) {
            return redirect()->route(Auth::check() ? 'dashboard' : 'login');
        }

        return view('install', ['step' => 'license', 'state' => $state, 'host' => Licensing::normalizeHost($request->getHost())]);
    }

    public function database(Request $request): RedirectResponse
    {
        if (Licensing::current()->state($request->getHost())->status !== 'no_database') {
            return redirect()->route('install');
        }

        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not prepare the database: '.str($e->getMessage())->limit(300).' Check the DB_ settings in your .env file.');
        }
        Licensing::reset();

        return redirect()->route('install')->with('success', 'Database ready.');
    }

    public function activate(Request $request): RedirectResponse
    {
        $request->validate(['license_key' => ['required', 'string', 'max:64', 'regex:/^\s*DLX(-[0-9A-Z]{5}){4}\s*$/i']], [
            'license_key.regex' => 'Installation codes look like DLX-XXXXX-XXXXX-XXXXX-XXXXX.',
        ]);
        if (Licensing::current()->state($request->getHost())->usable() && $this->hasAdmin()) {
            return redirect()->route('install'); // already licensed: change it from the admin License page
        }

        $result = Licensing::current()->activate($request->input('license_key'), $request->getHost());

        return $result['ok']
            ? redirect()->route('install')->with('success', $result['message'])
            : back()->withInput()->with('error', $result['message']);
    }

    public function recheck(Request $request): RedirectResponse
    {
        $result = Licensing::current()->check();

        return redirect()->route('install')->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function admin(Request $request): RedirectResponse
    {
        abort_unless(Licensing::current()->state($request->getHost())->usable() && ! $this->hasAdmin(), 403);

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120', 'not_regex:/[\r\n]/'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ]);

        Setting::set(['company_name' => $data['company_name'], 'company_email' => $data['email']]);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => Role::Admin,
            'is_active' => true,
        ]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Welcome! Delix is installed. Next: Settings, then Communication.');
    }

    private function hasAdmin(): bool
    {
        return User::where('role', Role::Admin->value)->exists();
    }
}
