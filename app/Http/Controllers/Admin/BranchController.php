<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Licensing\Licensing;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index()
    {
        return view('admin.branches.index', [
            'branches' => Branch::withCount([
                'parcels as active_count' => fn ($q) => $q->whereIn('status', ParcelStatus::active()),
                'users as rider_count' => fn ($q) => $q->where('role', Role::Rider),
                'users as staff_count' => fn ($q) => $q->whereIn('role', [Role::BranchManager, Role::BranchStaff]),
                'merchants',
            ])->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.branches.form', ['branch' => new Branch(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        if ($limit = Licensing::current()->branchLimitError()) {
            return back()->withInput()->with('error', $limit);
        }
        Branch::create($this->validated($request));

        return redirect()->route('admin.branches.index')->with('success', 'Branch created.');
    }

    public function edit(Branch $branch)
    {
        return view('admin.branches.form', compact('branch'));
    }

    public function update(Request $request, Branch $branch)
    {
        $branch->update($this->validated($request, $branch));

        return redirect()->route('admin.branches.index')->with('success', 'Branch updated.');
    }

    public function destroy(Branch $branch)
    {
        if ($branch->parcels()->exists() || $branch->users()->exists()) {
            $branch->update(['is_active' => false]);

            return back()->with('success', 'Branch has parcels or staff, so it was deactivated instead of deleted.');
        }
        $branch->delete();

        return back()->with('success', 'Branch deleted.');
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'alpha_num', 'max:10', Rule::unique('branches')->ignore($branch)],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);
        $data['code'] = strtoupper($data['code']);

        return $data;
    }
}
