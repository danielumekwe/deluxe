<x-layouts.app title="Users & Riders">
    <x-page-header title="Users & riders" subtitle="Every account across all panels.">
        <x-slot:actions>
            <a href="{{ route('admin.users.create', ['role' => 'rider']) }}" class="btn-secondary">+ Rider</a>
            <a href="{{ route('admin.users.create', ['role' => 'branch_staff']) }}" class="btn-primary">+ Account</a>
        </x-slot:actions>
    </x-page-header>
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-4">
        <input name="q" value="{{ request('q') }}" class="input" placeholder="Name or email">
        <select name="role" class="input"><option value="">All roles</option>@foreach (\App\Enums\Role::cases() as $r)<option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>@endforeach</select>
        <select name="branch_id" class="input"><option value="">All branches</option>@foreach ($branches as $id => $n)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $n }}</option>@endforeach</select>
        <button class="btn-dark">Filter</button>
    </form>
    @include('users._table', ['users' => $users, 'editRoute' => 'admin.users.edit', 'deleteRoute' => 'admin.users.destroy'])
</x-layouts.app>
