<x-layouts.app :title="$branch->exists ? 'Edit branch' : 'New branch'">
    <x-page-header :title="$branch->exists ? 'Edit '.$branch->name : 'New branch'" />
    <form method="POST" action="{{ $branch->exists ? route('admin.branches.update', $branch) : route('admin.branches.store') }}" class="card max-w-2xl space-y-4 p-6">
        @csrf @if ($branch->exists) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="name" label="Branch name" :value="$branch->name" required />
            <x-form.input name="code" label="Code" :value="$branch->code" required hint="Short code printed on labels, e.g. CEN" />
            <x-form.input name="city" label="City" :value="$branch->city" />
            <x-form.input name="phone" label="Phone" :value="$branch->phone" />
            <x-form.input name="address" label="Address" :value="$branch->address" class="sm:col-span-2" />
        </div>
        <x-form.checkbox name="is_active" label="Branch is active" :checked="$branch->is_active" />
        <div class="flex gap-2"><button class="btn-primary">Save</button><a href="{{ route('admin.branches.index') }}" class="btn-secondary">Cancel</a></div>
    </form>
</x-layouts.app>
