<x-layouts.app :title="$member->exists ? 'Edit '.$member->name : 'Add account'">
    <x-page-header :title="$member->exists ? 'Edit '.$member->name : 'Add account'" />
    <form method="POST" action="{{ $action }}" class="card max-w-3xl space-y-6 p-6">
        @csrf
        @if ($member->exists) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="name" label="Full name" :value="$member->name" required />
            <x-form.select name="role" label="Role" :options="$roles" :value="$member->role" required />
            <x-form.input name="email" type="email" label="Email (login)" :value="$member->email" required />
            <x-form.input name="phone" label="Phone" :value="$member->phone" />
            <x-form.input name="password" type="password" label="Password" :hint="$member->exists ? 'Leave blank to keep the current password' : 'At least 8 characters'" :required="! $member->exists" autocomplete="new-password" />
            @if ($branches->isNotEmpty())
                <x-form.select name="branch_id" label="Branch" :options="$branches" :value="$member->branch_id" placeholder="— None —" hint="Required for branch staff and riders" />
            @endif
            @if ($merchants->isNotEmpty())
                <x-form.select name="merchant_id" label="Merchant" :options="$merchants" :value="$member->merchant_id" placeholder="— None —" hint="Required for merchant and merchant staff" />
            @endif
        </div>
        <fieldset class="rounded-lg bg-slate-50 p-4">
            <legend class="px-1 text-sm font-semibold text-ink-900">Rider commission</legend>
            <p class="mb-3 text-xs text-slate-500">Only used for riders. Leave blank to use the default from Settings ({{ (new \App\Models\User)->commissionLabel() }}).</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.select name="commission_type" label="Type" :options="['flat' => 'Flat amount per delivery', 'percent' => '% of delivery charge']" :value="$member->commission_type" placeholder="Use default" />
                <x-form.input name="commission_value" type="number" step="0.01" min="0" label="Value" :value="$member->commission_value" />
            </div>
        </fieldset>
        <x-form.checkbox name="is_active" label="Account is active (can sign in)" :checked="$member->is_active ?? true" />
        <div class="flex gap-2">
            <button class="btn-primary">{{ $member->exists ? 'Save changes' : 'Create account' }}</button>
            <a href="{{ $back }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
</x-layouts.app>
