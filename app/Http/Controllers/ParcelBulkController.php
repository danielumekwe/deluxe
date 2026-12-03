<?php

namespace App\Http\Controllers;

use App\Enums\ParcelStatus;
use App\Enums\Role;
use App\Http\Requests\ParcelRequest;
use App\Models\Merchant;
use App\Models\Parcel;
use App\Models\TrackingStatus;
use App\Models\User;
use App\Services\ParcelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class ParcelBulkController extends Controller
{
    private const COLUMNS = [
        'recipient_name', 'recipient_phone', 'recipient_email', 'recipient_address', 'recipient_city',
        'category', 'weight', 'cod_amount', 'merchant_reference', 'description',
    ];

    public function __construct(private ParcelService $service) {}

    public function importForm(Request $request)
    {
        $this->authorize('create', Parcel::class);
        $user = $request->user();

        return view('parcels.import', [
            'merchants' => $user->role->isMerchant() ? collect() : Merchant::where('is_active', true)
                ->when($user->role->isBranch(), fn ($q) => $q->where('branch_id', $user->branch_id))
                ->orderBy('business_name')->pluck('business_name', 'id'),
            'columns' => self::COLUMNS,
        ]);
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::COLUMNS);
            fputcsv($out, ['Jane Doe', '+15551234567', 'jane@example.com', '12 Rose Street', 'Metro City', 'package', '1.5', '45.00', 'ORD-1001', 'Blue sneakers, size 8']);
            fclose($out);
        }, 'delix-parcel-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request)
    {
        $this->authorize('create', Parcel::class);
        $user = $request->user();

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'merchant_id' => [$user->role->isMerchant() ? 'nullable' : 'required', 'exists:merchants,id'],
        ]);

        $merchant = $user->role->isMerchant() ? $user->merchant : Merchant::findOrFail($request->integer('merchant_id'));
        abort_if($user->role->isBranch() && $merchant->branch_id !== $user->branch_id, 403);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($handle) ?: []);

        if ($missing = array_diff(['recipient_name', 'recipient_phone', 'recipient_address'], $header)) {
            return back()->with('error', 'Missing required columns: '.implode(', ', $missing));
        }

        $rows = [];
        $errors = [];
        $line = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $data = array_intersect_key(array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null)), array_flip(self::COLUMNS));
            $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data);
            $data['category'] = strtolower($data['category'] ?? '') ?: 'package';
            $data['weight'] = $data['weight'] ?? '' ?: 1;
            $data['cod_amount'] = $data['cod_amount'] ?? '' ?: 0;

            $v = Validator::make($data, ParcelRequest::baseRules());
            if ($v->fails()) {
                $errors[] = "Row {$line}: ".implode(' ', $v->errors()->all());
            } else {
                $rows[] = array_filter($v->validated(), fn ($x) => $x !== null && $x !== '');
            }
            if ($line > 1001) {
                $errors[] = 'Import is limited to 1,000 rows per file.';
                break;
            }
        }
        fclose($handle);

        if ($errors) {
            return back()->with('import_errors', array_slice($errors, 0, 20))->with('error', count($errors).' row(s) have problems. Nothing was imported.');
        }
        if (! $rows) {
            return back()->with('error', 'The file has no parcel rows.');
        }

        foreach ($rows as $data) {
            if ($user->role->isBranch()) {
                $data['branch_id'] = $user->branch_id;
            }
            $this->service->create($merchant, $data, $user);
        }

        return redirect()->route('parcels.index', ['status' => 'pending'])->with('success', count($rows).' parcels imported for '.$merchant->business_name.'.');
    }

    public function export(Request $request)
    {
        $query = Parcel::visibleTo($request->user())
            ->search($request->query('q'))
            ->when(ParcelStatus::tryFrom((string) $request->query('status')), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('status') === 'active', fn ($q) => $q->whereIn('status', ParcelStatus::active()))
            ->when($request->query('merchant_id'), fn ($q, $id) => $q->where('merchant_id', $id))
            ->when($request->query('branch_id'), fn ($q, $id) => $q->where('branch_id', $id))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->with(['merchant', 'branch', 'rider'])->latest('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['tracking_code', 'status', 'merchant', 'merchant_reference', 'branch', 'rider', 'recipient_name', 'recipient_phone', 'recipient_address', 'recipient_city', 'weight', 'cod_amount', 'delivery_charge', 'created_at', 'delivered_at']);
            $query->chunk(500, function ($parcels) use ($out) {
                foreach ($parcels as $p) {
                    fputcsv($out, [$p->tracking_code, $p->status->label(), $p->merchant->business_name, $p->merchant_reference, $p->branch?->name, $p->rider?->name, $p->recipient_name, $p->recipient_phone, $p->recipient_address, $p->recipient_city, $p->weight, $p->cod_amount, $p->delivery_charge, $p->created_at, $p->delivered_at]);
                }
            });
            fclose($out);
        }, 'parcels-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function bulk(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['labels', 'assign', 'status'])],
            'rider_id' => ['required_if:action,assign', 'nullable', 'integer'],
            'event' => ['required_if:action,status', 'nullable', 'string', 'regex:/^(status|update):[a-z0-9_]+$/'],
            'location' => ['nullable', 'string', 'max:120'],
        ], ['ids.required' => 'Select at least one parcel.']);

        $parcels = Parcel::visibleTo($user)->whereIn('id', $data['ids'])->with('merchant', 'branch')->get();

        if ($data['action'] === 'labels') {
            return view('parcels.label', ['parcels' => $parcels]);
        }

        abort_unless($user->role->isOperations(), 403);
        $done = 0;
        $skipped = [];

        if ($data['action'] === 'assign') {
            $rider = User::where('role', Role::Rider)->where('is_active', true)
                ->when($user->role->isBranch(), fn ($q) => $q->where('branch_id', $user->branch_id))
                ->findOrFail($data['rider_id']);
            foreach ($parcels as $parcel) {
                try {
                    $this->service->assignRider($parcel, $rider, $user);
                    $done++;
                } catch (InvalidArgumentException) {
                    $skipped[] = $parcel->tracking_code;
                }
            }
            $message = "Assigned {$done} parcel(s) to {$rider->name}.";
        } else {
            [$kind, $value] = explode(':', $data['event'], 2);
            $status = $kind === 'status' ? (ParcelStatus::tryFrom($value) ?? abort(422)) : null;
            $custom = $kind === 'update' ? TrackingStatus::availableTo($user)->findOrFail($value) : null;
            foreach ($parcels as $parcel) {
                try {
                    $status
                        ? $this->service->transition($parcel, $status, $user, $data['location'] ?? null)
                        : $this->service->addUpdate($parcel, $custom->name, $user, $data['location'] ?? null, null, $custom->is_public, $custom->notify_customer);
                    $done++;
                } catch (InvalidArgumentException) {
                    $skipped[] = $parcel->tracking_code;
                }
            }
            $message = $status ? "Moved {$done} parcel(s) to {$status->label()}." : "Recorded \"{$custom->name}\" on {$done} parcel(s).";
        }

        if ($skipped) {
            $message .= ' Skipped '.count($skipped).' that could not make this change ('.implode(', ', array_slice($skipped, 0, 5)).(count($skipped) > 5 ? '…' : '').').';
        }

        return back()->with($done ? 'success' : 'error', $message);
    }
}
