<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ParcelStatus;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Parcel;
use App\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = Carbon::parse($request->query('from', now()->startOfMonth()->toDateString()))->startOfDay();
        $to = Carbon::parse($request->query('to', now()->toDateString()))->endOfDay();
        $branchId = $request->integer('branch_id') ?: null;

        $created = Parcel::whereBetween('created_at', [$from, $to])->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $delivered = Parcel::where('status', ParcelStatus::Delivered)->whereBetween('delivered_at', [$from, $to])->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $revenue = (float) (clone $delivered)->sum('delivery_charge');
        $commission = (float) (clone $delivered)->sum('rider_commission');
        $byStatus = (clone $created)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        $paidOut = Payout::where('status', 'paid')->whereBetween('paid_at', [$from, $to])
            ->selectRaw('type, SUM(amount) s, COUNT(*) c')->groupBy('type')->get()->keyBy('type');

        $summary = [
            'Parcels booked' => number_format((clone $created)->count()),
            'Parcels delivered' => number_format((clone $delivered)->count()),
            'Returned' => number_format($byStatus[ParcelStatus::Returned->value] ?? 0),
            'Cancelled' => number_format($byStatus[ParcelStatus::Cancelled->value] ?? 0),
            'COD collected' => money((clone $delivered)->sum('cod_amount')),
            'Delivery revenue' => money($revenue),
            'Rider commission' => money($commission),
            'Gross margin' => money($revenue - $commission),
            'Paid to merchants' => money($paidOut['merchant']->s ?? 0),
            'Paid to riders' => money($paidOut['rider']->s ?? 0),
        ];

        $days = collect();
        for ($d = $from->copy(); $d <= $to && $days->count() < 370; $d->addDay()) {
            $days->push($d->toDateString());
        }
        $daily = (clone $delivered)->selectRaw('DATE(delivered_at) d, SUM(delivery_charge) rev, SUM(rider_commission) comm, SUM(cod_amount) cod')->groupBy('d')->get()->keyBy('d');
        $chart = [
            'type' => 'bar',
            'data' => [
                'labels' => $days->map(fn ($d) => Carbon::parse($d)->format('M j')),
                'datasets' => [
                    ['label' => 'Delivery revenue', 'data' => $days->map(fn ($d) => round((float) ($daily[$d]->rev ?? 0), 2))],
                    ['label' => 'Rider commission', 'data' => $days->map(fn ($d) => round((float) ($daily[$d]->comm ?? 0), 2))],
                ],
            ],
        ];

        $merchants = (clone $delivered)->selectRaw('merchant_id, COUNT(*) c, SUM(cod_amount) cod, SUM(delivery_charge) rev')
            ->groupBy('merchant_id')->orderByDesc('c')->with('merchant')->get();

        $riders = (clone $delivered)->whereNotNull('rider_id')->selectRaw('rider_id, COUNT(*) c, SUM(rider_commission) comm, SUM(cod_amount) cod')
            ->groupBy('rider_id')->orderByDesc('c')->with('rider.branch')->get();

        $branches = Branch::orderBy('name')->get()->map(function ($b) use ($from, $to) {
            $q = Parcel::where('branch_id', $b->id);
            $del = (clone $q)->where('status', ParcelStatus::Delivered)->whereBetween('delivered_at', [$from, $to]);

            return (object) [
                'branch' => $b,
                'booked' => (clone $q)->whereBetween('created_at', [$from, $to])->count(),
                'delivered' => (clone $del)->count(),
                'returned' => (clone $q)->where('status', ParcelStatus::Returned)->whereHas('events', fn ($e) => $e->where('status', ParcelStatus::Returned)->whereBetween('created_at', [$from, $to]))->count(),
                'revenue' => (float) (clone $del)->sum('delivery_charge'),
                'commission' => (float) (clone $del)->sum('rider_commission'),
            ];
        });

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($summary, $merchants, $riders, $from, $to) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Delix report', $from->toDateString(), $to->toDateString()]);
                foreach ($summary as $k => $v) {
                    fputcsv($out, [$k, $v]);
                }
                fputcsv($out, []);
                fputcsv($out, ['Merchant', 'Delivered', 'COD collected', 'Delivery charges']);
                foreach ($merchants as $m) {
                    fputcsv($out, [$m->merchant->business_name, $m->c, $m->cod, $m->rev]);
                }
                fputcsv($out, []);
                fputcsv($out, ['Rider', 'Branch', 'Delivered', 'COD handled', 'Commission']);
                foreach ($riders as $r) {
                    fputcsv($out, [$r->rider->name, $r->rider->branch?->name, $r->c, $r->cod, $r->comm]);
                }
                fclose($out);
            }, "delix-report-{$from->toDateString()}-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv']);
        }

        return view('admin.reports', [
            'from' => $from, 'to' => $to, 'summary' => $summary, 'chart' => $chart,
            'merchants' => $merchants, 'riders' => $riders, 'branches' => $branches,
            'branchOptions' => Branch::orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
