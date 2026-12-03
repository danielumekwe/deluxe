<?php

namespace App\Http\Controllers\Admin\Communication;

use App\Http\Controllers\Controller;
use App\Jobs\SendCommunication;
use App\Models\NotificationLog;
use App\Services\Communication\Sms\SmsManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $logs = $this->filtered($request)->with('parcel:id,tracking_code')->latest('id')->paginate(40)->withQueryString();

        return view('admin.communication.logs.index', [
            'logs' => $logs,
            'providers' => NotificationLog::whereNotNull('provider')->distinct()->orderBy('provider')->pluck('provider'),
            'retryable' => $this->filtered($request)->whereIn('status', ['failed', 'rejected'])->whereNotNull('message')->where('event', '!=', 'test')->count(),
            'smsLabels' => array_map(fn ($p) => $p['label'], SmsManager::PROVIDERS) + ['whatsapp' => 'WhatsApp Cloud API'],
        ]);
    }

    public function show(NotificationLog $log)
    {
        return view('admin.communication.logs.show', ['log' => $log->load('parcel')]);
    }

    public function retry(NotificationLog $log)
    {
        if (! $log->canRetry()) {
            return back()->with('error', 'Only failed or rejected notifications can be retried.');
        }
        $this->requeue($log);

        return back()->with('success', 'Notification queued for another attempt.');
    }

    /** Retry every eligible failure matching the current filters (max 200 at a time). */
    public function retryFailed(Request $request)
    {
        $logs = $this->filtered($request)->whereIn('status', ['failed', 'rejected'])->whereNotNull('message')
            ->where('event', '!=', 'test')->limit(200)->get();
        $logs->each(fn ($log) => $this->requeue($log));

        return back()->with('success', $logs->count().' notification(s) queued for another attempt.');
    }

    private function requeue(NotificationLog $log): void
    {
        $log->update(['status' => 'queued', 'error' => null]);
        SendCommunication::dispatch($log->id);
    }

    private function filtered(Request $request): Builder
    {
        return NotificationLog::query()
            ->when(in_array($request->query('channel'), ['email', 'sms', 'whatsapp'], true), fn ($q) => $q->where('channel', $request->query('channel')))
            ->when(array_key_exists((string) $request->query('status'), NotificationLog::STATUSES), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('provider'), fn ($q) => $q->where('provider', $request->query('provider')))
            ->when($request->filled('recipient'), fn ($q) => $q->where('recipient', 'like', '%'.trim($request->query('recipient')).'%'))
            ->when($this->date($request->query('from')), fn ($q, $d) => $q->where('created_at', '>=', $d->startOfDay()))
            ->when($this->date($request->query('to')), fn ($q, $d) => $q->where('created_at', '<=', $d->endOfDay()));
    }

    private function date(?string $value): ?Carbon
    {
        try {
            return $value ? Carbon::createFromFormat('Y-m-d', $value) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
