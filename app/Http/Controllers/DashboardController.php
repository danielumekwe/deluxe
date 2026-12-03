<?php

namespace App\Http\Controllers;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Models\Branch;
use App\Models\Parcel;
use App\Models\Payout;
use App\Models\User;
use App\Services\PayoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    /** Widgets each panel can show, in display order. */
    public static function widgetsFor(User $user): array
    {
        $w = ['stats' => 'Key figures', 'trend' => 'Parcel volume (30 days)', 'status' => 'Status breakdown'];

        return match (true) {
            $user->isAdmin() => $w + ['revenue' => 'Revenue & COD (30 days)', 'branches' => 'Branch performance', 'merchants' => 'Top merchants', 'recent' => 'Recent parcels'],
            $user->role->isBranch() => $w + ['riders' => 'Rider workload', 'unassigned' => 'Unassigned parcels', 'recent' => 'Recent parcels'],
            $user->role->isMerchant() => $w + ['recent' => 'Recent parcels'] + ($user->role === Role::Merchant ? ['finance' => 'Payout summary'] : []),
            default => ['stats' => 'Key figures', 'queue' => 'My delivery queue', 'earnings' => 'Earnings (30 days)'],
        };
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $available = self::widgetsFor($user);
        $enabled = array_values(array_intersect(array_keys($available), $user->dashboard_widgets ?? array_keys($available)));
        $scope = fn () => Parcel::visibleTo($user);
        $since = now()->subDays(29)->startOfDay();
        $monthStart = now()->startOfMonth();

        $data = ['available' => $available, 'enabled' => $enabled];
        $show = fn (string $key) => in_array($key, $enabled, true);

        if ($show('stats')) {
            $data['stats'] = $this->stats($user, $scope, $monthStart);
        }

        if ($show('trend')) {
            $created = $scope()->where('created_at', '>=', $since)->selectRaw('DATE(created_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');
            $delivered = $scope()->where('delivered_at', '>=', $since)->selectRaw('DATE(delivered_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');
            $data['trend'] = $this->series($since, ['Created' => $created, 'Delivered' => $delivered], 'line');
        }

        if ($show('status')) {
            $counts = $scope()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
            $statuses = collect(ParcelStatus::cases())->filter(fn ($s) => ($counts[$s->value] ?? 0) > 0);
            $data['status'] = [
                'type' => 'doughnut',
                'data' => [
                    'labels' => $statuses->map->label()->values(),
                    'datasets' => [['data' => $statuses->map(fn ($s) => $counts[$s->value])->values()]],
                ],
            ];
        }

        if ($show('revenue')) {
            $rows = $scope()->where('status', ParcelStatus::Delivered)->where('delivered_at', '>=', $since)
                ->selectRaw('DATE(delivered_at) as d, SUM(delivery_charge) as rev, SUM(cod_amount) as cod, SUM(rider_commission) as comm')
                ->groupBy('d')->get()->keyBy('d');
            $data['revenue'] = $this->series($since, [
                'Delivery revenue' => $rows->map(fn ($r) => round((float) $r->rev, 2)),
                'Rider commission' => $rows->map(fn ($r) => round((float) $r->comm, 2)),
            ], 'bar');
        }

        if ($show('branches')) {
            $data['branches'] = Branch::withCount([
                'parcels as total',
                'parcels as active' => fn ($q) => $q->whereIn('status', ParcelStatus::active()),
                'parcels as delivered' => fn ($q) => $q->where('status', ParcelStatus::Delivered),
                'parcels as returned' => fn ($q) => $q->where('status', ParcelStatus::Returned),
            ])->withSum(['parcels as revenue' => fn ($q) => $q->where('status', ParcelStatus::Delivered)], 'delivery_charge')->orderBy('name')->get();
        }

        if ($show('merchants')) {
            $data['merchants'] = Parcel::where('created_at', '>=', $monthStart)
                ->selectRaw('merchant_id, COUNT(*) as parcels, SUM(CASE WHEN status = ? THEN cod_amount ELSE 0 END) as cod', [ParcelStatus::Delivered->value])
                ->groupBy('merchant_id')->orderByDesc('parcels')->limit(5)->with('merchant')->get();
        }

        if ($show('riders')) {
            $data['riders'] = User::where('role', Role::Rider)->where('branch_id', $user->branch_id)
                ->withCount([
                    'riderParcels as active' => fn ($q) => $q->whereIn('status', ParcelStatus::active()),
                    'riderParcels as out' => fn ($q) => $q->where('status', ParcelStatus::OutForDelivery),
                    'riderParcels as delivered_today' => fn ($q) => $q->where('status', ParcelStatus::Delivered)->whereDate('delivered_at', today()),
                ])->orderByDesc('active')->get();
        }

        if ($show('unassigned')) {
            $data['unassigned'] = $scope()->whereNull('rider_id')->whereNotIn('status', [ParcelStatus::Delivered, ParcelStatus::Returned, ParcelStatus::Cancelled])
                ->with('merchant')->oldest()->limit(8)->get();
        }

        if ($show('recent')) {
            $data['recent'] = $scope()->with(['merchant', 'rider'])->latest('updated_at')->limit(8)->get();
        }

        if ($show('finance')) {
            $merchant = $user->merchant;
            $data['finance'] = [
                'unpaid' => $merchant->unpaidBalance(),
                'pending' => (float) $merchant->payouts()->where('status', 'pending')->sum('amount'),
                'last' => $merchant->payouts()->where('status', 'paid')->latest('paid_at')->first(),
            ];
        }

        if ($show('queue')) {
            $data['queue'] = $scope()->whereIn('status', ParcelStatus::active())
                ->orderByRaw('CASE status WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END', [ParcelStatus::OutForDelivery->value, ParcelStatus::FailedDelivery->value])
                ->with('merchant')->limit(20)->get();
        }

        if ($show('earnings')) {
            $rows = $scope()->where('status', ParcelStatus::Delivered)->where('delivered_at', '>=', $since)
                ->selectRaw('DATE(delivered_at) as d, SUM(rider_commission) as c')->groupBy('d')->pluck('c', 'd');
            $data['earnings'] = $this->series($since, ['Commission' => $rows], 'bar');
        }

        return view('dashboard.index', $data);
    }

    public function widgets(Request $request)
    {
        $keys = array_keys(self::widgetsFor($request->user()));
        $data = $request->validate(['widgets' => ['array'], 'widgets.*' => [Rule::in($keys)]]);
        $request->user()->update(['dashboard_widgets' => array_values($data['widgets'] ?? [])]);

        return back()->with('success', 'Dashboard updated.');
    }

    private function stats(User $user, callable $scope, Carbon $monthStart): array
    {
        $active = $scope()->whereIn('status', ParcelStatus::active())->count();
        $pending = $scope()->where('status', ParcelStatus::Pending)->count();
        $deliveredMonth = $scope()->where('status', ParcelStatus::Delivered)->where('delivered_at', '>=', $monthStart);
        $deliveredCount = (clone $deliveredMonth)->count();
        $returnedMonth = $scope()->where('status', ParcelStatus::Returned)
            ->whereHas('events', fn ($q) => $q->where('status', ParcelStatus::Returned)->where('created_at', '>=', $monthStart))->count();
        $closedMonth = $deliveredCount + $returnedMonth;
        $rate = $closedMonth ? round($deliveredCount / $closedMonth * 100) : null;
        $parcels = route('parcels.index');

        if ($user->role === Role::Rider) {
            return [
                ['Out for delivery', $scope()->where('status', ParcelStatus::OutForDelivery)->count(), 'Parcels in your bag', 'indigo', $parcels.'?status=out_for_delivery'],
                ['Delivered today', $scope()->where('status', ParcelStatus::Delivered)->whereDate('delivered_at', today())->count(), $deliveredCount.' this month', 'green', null],
                ['Unpaid commission', money($user->unpaidCommission()), $user->commissionLabel(), 'brand', route('payouts.index')],
                ['Success rate', $rate !== null ? $rate.'%' : '—', 'Delivered vs returned, this month', 'blue', null],
            ];
        }

        $stats = [
            ['Awaiting pickup', $pending, 'Created, not yet collected', 'amber', $parcels.'?status=pending'],
            ['In the pipeline', $active, 'Picked up → out for delivery', 'indigo', $parcels.'?status=active'],
            ['Delivered this month', $deliveredCount, $rate !== null ? $rate.'% success rate' : null, 'green', $parcels.'?status=delivered'],
        ];

        if ($user->role->isMerchant()) {
            $stats[] = ['COD collected this month', money((clone $deliveredMonth)->sum('cod_amount')), 'From delivered parcels', 'brand', null];
        } else {
            $stats[] = ['Delivery revenue this month', money((clone $deliveredMonth)->sum('delivery_charge')), money((clone $deliveredMonth)->sum('cod_amount')).' COD collected', 'brand', null];
        }

        if ($user->isAdmin()) {
            $svc = app(PayoutService::class);
            $stats[] = ['Owed to merchants', money($svc->merchantBalances()->sum('unpaid_amount')), 'Unpaid delivered COD', 'rose', route('payouts.balances')];
            $stats[] = ['Owed to riders', money($svc->riderBalances()->sum('unpaid_amount')), 'Unpaid commission', 'blue', route('payouts.balances')];
            $stats[] = ['Pending payouts', money(Payout::where('status', 'pending')->sum('amount')), 'Created, awaiting payment', 'amber', route('payouts.balances')];
            $stats[] = ['Parcels today', Parcel::whereDate('created_at', today())->count(), 'New bookings', 'slate', null];
        }

        return $stats;
    }

    /** Build a daily chart config over the last 30 days. */
    private function series(Carbon $since, array $sets, string $type): array
    {
        $days = collect(range(0, 29))->map(fn ($i) => $since->copy()->addDays($i));

        return [
            'type' => $type,
            'data' => [
                'labels' => $days->map->format('M j'),
                'datasets' => collect($sets)->map(fn ($values, $label) => [
                    'label' => $label,
                    'data' => $days->map(fn ($d) => (float) ($values[$d->toDateString()] ?? 0)),
                ])->values(),
            ],
        ];
    }
}
