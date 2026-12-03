<?php

namespace App\Http\Controllers;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Models\Merchant;
use App\Models\Parcel;
use App\Models\Payout;
use App\Models\User;
use App\Services\PayoutService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class PayoutController extends Controller
{
    public function __construct(private PayoutService $service) {}

    /** Payout history (all roles, scoped). */
    public function index(Request $request)
    {
        $user = $request->user();
        abort_if($user->role === Role::MerchantStaff, 403);

        $payouts = Payout::visibleTo($user)
            ->when(in_array($request->query('type'), ['merchant', 'rider'], true), fn ($q) => $q->where('type', $request->query('type')))
            ->when(in_array($request->query('status'), ['pending', 'paid'], true), fn ($q) => $q->where('status', $request->query('status')))
            ->with(['merchant', 'rider'])->latest('id')->paginate(25)->withQueryString();

        $summary = match (true) {
            $user->role === Role::Merchant => $this->merchantSummary($user->merchant),
            $user->role === Role::Rider => $this->riderSummary($user),
            default => null,
        };

        return view('payouts.index', compact('payouts', 'summary'));
    }

    /** Unpaid balances, ready to settle (admin) or review (branch). */
    public function balances(Request $request)
    {
        $user = $request->user();
        $branchId = $user->role->isBranch() ? $user->branch_id : null;

        return view('payouts.balances', [
            'merchants' => $user->isAdmin() ? $this->service->merchantBalances() : collect(),
            'riders' => $this->service->riderBalances($branchId),
            'pending' => Payout::visibleTo($user)->where('status', 'pending')->with(['merchant', 'rider'])->latest()->get(),
            'recent' => Payout::visibleTo($user)->where('status', 'paid')->with(['merchant', 'rider'])->latest('paid_at')->limit(8)->get(),
        ]);
    }

    /** Create one payout per selected merchant/rider (bulk payout). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['merchant', 'rider'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'note' => ['nullable', 'string', 'max:255'],
            'mark_paid' => ['nullable', 'boolean'],
        ], ['ids.required' => 'Select at least one payee.']);

        $created = 0;
        $total = 0.0;
        $errors = [];

        foreach ($data['ids'] as $id) {
            try {
                $payout = $data['type'] === 'merchant'
                    ? $this->service->createMerchantPayout(Merchant::findOrFail($id), $request->user(), $data['note'] ?? null)
                    : $this->service->createRiderPayout(User::where('role', Role::Rider)->findOrFail($id), $request->user(), $data['note'] ?? null);

                if ($request->boolean('mark_paid')) {
                    $this->service->markPaid($payout, $request->user());
                }
                $created++;
                $total += (float) $payout->amount;
            } catch (InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }

        $msg = "Created {$created} payout(s) totalling ".money($total).($request->boolean('mark_paid') ? ', marked as paid.' : ', awaiting payment.');

        return back()->with($created ? 'success' : 'error', $created ? $msg : implode(' ', $errors));
    }

    public function show(Request $request, Payout $payout)
    {
        abort_unless(Payout::visibleTo($request->user())->whereKey($payout->id)->exists(), 403);

        $column = $payout->type === 'merchant' ? 'merchant_payout_id' : 'rider_payout_id';

        return view('payouts.show', [
            'payout' => $payout->load(['merchant', 'rider.branch', 'creator', 'payer']),
            'parcels' => Parcel::where($column, $payout->id)->with('merchant')->orderBy('delivered_at')->get(),
        ]);
    }

    public function markPaid(Request $request, Payout $payout)
    {
        $data = $request->validate([
            'method' => ['nullable', Rule::in(array_keys(Payout::METHODS))],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $this->service->markPaid($payout, $request->user(), $data['method'] ?? null, $data['transaction_ref'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Payout {$payout->reference} marked as paid.");
    }

    public function destroy(Payout $payout)
    {
        try {
            $this->service->cancel($payout);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('payouts.balances')->with('success', 'Payout cancelled; its parcels are back in the unpaid balance.');
    }

    private function merchantSummary(Merchant $merchant): array
    {
        $delivered = $merchant->parcels()->where('status', ParcelStatus::Delivered);

        return [
            'Unpaid balance' => money($merchant->unpaidBalance()),
            'Awaiting payment' => money($merchant->payouts()->where('status', 'pending')->sum('amount')),
            'Paid out (all time)' => money($merchant->payouts()->where('status', 'paid')->sum('amount')),
            'COD collected (all time)' => money((clone $delivered)->sum('cod_amount')),
        ];
    }

    private function riderSummary(User $rider): array
    {
        return [
            'Unpaid commission' => money($rider->unpaidCommission()),
            'Awaiting payment' => money(Payout::where('rider_id', $rider->id)->where('status', 'pending')->sum('amount')),
            'Paid (all time)' => money(Payout::where('rider_id', $rider->id)->where('status', 'paid')->sum('amount')),
            'Commission rate' => $rider->commissionLabel(),
        ];
    }
}
