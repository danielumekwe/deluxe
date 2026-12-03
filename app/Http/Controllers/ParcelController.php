<?php

namespace App\Http\Controllers;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Http\Requests\ParcelRequest;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\Parcel;
use App\Models\TrackingStatus;
use App\Models\User;
use App\Policies\ParcelPolicy;
use App\Services\ParcelService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class ParcelController extends Controller
{
    public function __construct(private ParcelService $service) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $base = Parcel::visibleTo($user);
        $query = $this->filtered(clone $base, $request);

        $counts = $this->filtered(clone $base, $request, withStatus: false)
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('parcels.index', [
            'parcels' => $query->with(['merchant', 'branch', 'rider'])->latest('id')->paginate(25)->withQueryString(),
            'counts' => $counts,
            'filters' => $this->filterOptions($user),
            'riders' => $user->role->isOperations() ? $this->ridersFor($user) : collect(),
            'customStatuses' => $user->role->isOperations() ? TrackingStatus::availableTo($user)->get() : collect(),
        ]);
    }

    public function create(Request $request)
    {
        $this->authorize('create', Parcel::class);

        return view('parcels.form', ['parcel' => new Parcel(['category' => 'package', 'weight' => 1]), ...$this->formOptions($request->user())]);
    }

    public function store(ParcelRequest $request)
    {
        $this->authorize('create', Parcel::class);
        $user = $request->user();
        $data = $request->validated();

        $merchant = $user->role->isMerchant() ? $user->merchant : Merchant::findOrFail($data['merchant_id']);
        if ($user->role->isBranch()) {
            $data['branch_id'] = $user->branch_id;
        }
        unset($data['merchant_id']);

        $parcel = $this->service->create($merchant, array_filter($data, fn ($v) => $v !== null && $v !== ''), $user);

        return redirect()->route('parcels.show', $parcel)->with('success', "Parcel {$parcel->tracking_code} created.");
    }

    public function show(Request $request, Parcel $parcel)
    {
        $this->authorize('view', $parcel);
        $user = $request->user();
        $parcel->load(['merchant', 'branch', 'rider', 'creator', 'events.user', 'merchantPayout', 'riderPayout']);

        return view('parcels.show', [
            'parcel' => $parcel,
            'nextStatuses' => app(ParcelPolicy::class)->allowedStatuses($user, $parcel),
            'customStatuses' => $user->can('addUpdate', $parcel) ? TrackingStatus::availableTo($user)->get() : collect(),
            'riders' => $user->can('assignRider', $parcel) ? $this->ridersFor($user, $parcel->branch_id) : collect(),
        ]);
    }

    public function edit(Request $request, Parcel $parcel)
    {
        $this->authorize('update', $parcel);

        return view('parcels.form', ['parcel' => $parcel, ...$this->formOptions($request->user())]);
    }

    public function update(ParcelRequest $request, Parcel $parcel)
    {
        $this->authorize('update', $parcel);
        $data = $request->validated();

        if (isset($data['weight']) && ! isset($data['delivery_charge']) && (float) $data['weight'] !== (float) $parcel->weight) {
            $data['delivery_charge'] = $parcel->merchant->chargeFor((float) $data['weight']);
        }
        unset($data['merchant_id']);
        $parcel->update($data);

        return redirect()->route('parcels.show', $parcel)->with('success', 'Parcel details updated.');
    }

    /**
     * Record an event. The "event" field is one of:
     *   status:<value>   move along the normal flow
     *   update:<id>      a custom tracking status (keeps the core status)
     *   other            a one-off update typed by the user
     *   override:<value> admin correction to any core status
     */
    public function status(Request $request, Parcel $parcel)
    {
        $user = $request->user();
        $data = $request->validate([
            'event' => ['required', 'string', 'regex:/^(status|update|override):[a-z0-9_]+$|^other$/'],
            'custom_title' => ['required_if:event,other', 'nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'is_public' => ['nullable', 'boolean'],
            'notify' => ['nullable', 'boolean'],
        ], ['event.required' => 'Choose an event to record.', 'custom_title.required_if' => 'Type the update you want to record.']);

        [$kind, $value] = array_pad(explode(':', $data['event'], 2), 2, null);
        $location = $data['location'] ?? null;
        $note = $data['note'] ?? null;

        try {
            switch ($kind) {
                case 'status':
                    $allowed = app(ParcelPolicy::class)->allowedStatuses($user, $parcel);
                    $to = ParcelStatus::tryFrom($value);
                    abort_unless($to && in_array($to, $allowed, true), 403);
                    $this->service->transition($parcel, $to, $user, $location, $note);
                    $message = 'Status updated to '.$to->label().'.';
                    break;

                case 'update':
                    $this->authorize('addUpdate', $parcel);
                    $custom = TrackingStatus::availableTo($user)->findOrFail($value);
                    $this->service->addUpdate($parcel, $custom->name, $user, $location, $note, $custom->is_public, $custom->notify_customer);
                    $message = "Update recorded: {$custom->name}.";
                    break;

                case 'other':
                    $this->authorize('addUpdate', $parcel);
                    abort_if($user->role === Role::Rider, 403); // riders pick from the list
                    $public = $request->boolean('is_public', true);
                    $this->service->addUpdate($parcel, trim($data['custom_title']), $user, $location, $note, $public, $public && $request->boolean('notify'));
                    $message = 'Update recorded: '.trim($data['custom_title']).'.';
                    break;

                default: // override
                    $this->authorize('overrideStatus', $parcel);
                    $to = ParcelStatus::tryFrom($value) ?? abort(422);
                    $this->service->override($parcel, $to, $user, $location, $note);
                    $message = 'Status corrected to '.$to->label().'.';
            }
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    public function assign(Request $request, Parcel $parcel)
    {
        $this->authorize('assignRider', $parcel);
        $data = $request->validate(['rider_id' => ['required', 'exists:users,id']]);
        $rider = $this->ridersFor($request->user())->firstWhere('id', (int) $data['rider_id']);
        abort_unless($rider, 422, 'Rider not available for this branch.');

        try {
            $this->service->assignRider($parcel, $rider, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Assigned to {$rider->name}.");
    }

    public function cancel(Request $request, Parcel $parcel)
    {
        $this->authorize('cancel', $parcel);
        $this->service->transition($parcel, ParcelStatus::Cancelled, $request->user(), note: $request->input('note'));

        return back()->with('success', 'Parcel cancelled.');
    }

    public function destroy(Parcel $parcel)
    {
        $this->authorize('delete', $parcel);
        abort_if($parcel->merchant_payout_id || $parcel->rider_payout_id, 422, 'Parcels included in a payout cannot be deleted.');
        $parcel->delete();

        return redirect()->route('parcels.index')->with('success', 'Parcel deleted.');
    }

    public function label(Parcel $parcel)
    {
        $this->authorize('view', $parcel);

        return view('parcels.label', ['parcels' => collect([$parcel->load('merchant', 'branch')])]);
    }

    /** Apply list filters from the query string. */
    private function filtered($query, Request $request, bool $withStatus = true)
    {
        return $query
            ->search($request->query('q'))
            ->when($withStatus && $request->query('status') === 'active', fn ($q) => $q->whereIn('status', ParcelStatus::active()))
            ->when($withStatus && ParcelStatus::tryFrom((string) $request->query('status')), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('merchant_id'), fn ($q, $id) => $q->where('merchant_id', $id))
            ->when($request->query('branch_id'), fn ($q, $id) => $q->where('branch_id', $id))
            ->when($request->query('rider_id') === 'none', fn ($q) => $q->whereNull('rider_id'))
            ->when(is_numeric($request->query('rider_id')), fn ($q) => $q->where('rider_id', $request->query('rider_id')))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d));
    }

    private function filterOptions(User $user): array
    {
        return [
            'merchants' => in_array($user->role, [Role::Admin, Role::BranchManager, Role::BranchStaff], true)
                ? Merchant::when($user->role->isBranch(), fn ($q) => $q->where('branch_id', $user->branch_id))->orderBy('business_name')->pluck('business_name', 'id')
                : collect(),
            'branches' => $user->isAdmin() ? Branch::orderBy('name')->pluck('name', 'id') : collect(),
        ];
    }

    private function formOptions(User $user): array
    {
        return [
            'merchants' => $user->role->isMerchant() ? collect() : Merchant::where('is_active', true)
                ->when($user->role->isBranch(), fn ($q) => $q->where('branch_id', $user->branch_id))
                ->orderBy('business_name')->pluck('business_name', 'id'),
            'branches' => $user->isAdmin() ? Branch::where('is_active', true)->orderBy('name')->pluck('name', 'id') : collect(),
        ];
    }

    private function ridersFor(User $user, ?int $branchId = null)
    {
        return User::where('role', Role::Rider)->where('is_active', true)
            ->when($user->role->isBranch(), fn ($q) => $q->where('branch_id', $user->branch_id))
            ->when($branchId && $user->isAdmin(), fn ($q) => $q->orderByRaw('branch_id = ? desc', [$branchId]))
            ->with('branch')->orderBy('name')->get();
    }
}
