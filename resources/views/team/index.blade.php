@php($isBranch = auth()->user()->role === \App\Enums\Role::BranchManager)
<x-layouts.app :title="$isBranch ? 'Team & Riders' : 'Staff'">
    <x-page-header :title="$isBranch ? 'Team & riders' : 'Staff accounts'" :subtitle="$isBranch ? 'Branch staff and riders at '.auth()->user()->branch->name : 'People who can create and track parcels for '.auth()->user()->merchant->business_name">
        <x-slot:actions><a href="{{ route('team.create') }}" class="btn-primary">+ Add {{ $isBranch ? 'member' : 'staff' }}</a></x-slot:actions>
    </x-page-header>
    @include('users._table', ['users' => $members, 'editRoute' => 'team.edit', 'deleteRoute' => 'team.destroy'])
</x-layouts.app>
