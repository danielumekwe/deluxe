<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * WhatsApp Cloud API webhook: subscription verification (GET) and message status updates (POST).
 * Every POST must carry a valid X-Hub-Signature-256 made with the app secret.
 */
class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $token = Setting::secret('whatsapp_api_verify_token');
        // PHP turns "hub.mode" into "hub_mode" in the query array.
        $ok = $token && $request->query('hub_mode') === 'subscribe'
            && is_string($request->query('hub_verify_token')) && hash_equals($token, $request->query('hub_verify_token'));

        return $ok
            ? response((string) $request->query('hub_challenge'), 200, ['Content-Type' => 'text/plain'])
            : response('Forbidden', 403);
    }

    public function receive(Request $request): Response
    {
        if (! static::validSignature($request->getContent(), (string) $request->header('X-Hub-Signature-256'))) {
            return response('Invalid signature', 403);
        }

        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['statuses'] ?? []) as $status) {
                    if (is_array($status)) {
                        $this->applyStatus($status);
                    }
                }
                // Incoming customer messages are not stored: this app only sends notifications.
            }
        }

        return response('OK', 200);
    }

    public static function validSignature(string $payload, string $header): bool
    {
        $secret = Setting::secret('whatsapp_api_app_secret');
        if (! $secret || ! str_starts_with($header, 'sha256=')) {
            return false;
        }

        return hash_equals('sha256='.hash_hmac('sha256', $payload, $secret), $header);
    }

    /** Move a log forward only: accepted → delivered, or → failed if not yet delivered. */
    private function applyStatus(array $status): void
    {
        $id = (string) ($status['id'] ?? '');
        if ($id === '') {
            return;
        }
        $log = NotificationLog::where('channel', 'whatsapp')->where('provider', 'whatsapp')->where('provider_message_id', $id)->first();
        if (! $log) {
            return;
        }
        $at = isset($status['timestamp']) && ctype_digit((string) $status['timestamp']) ? Carbon::createFromTimestamp((int) $status['timestamp']) : now();

        switch ($status['status'] ?? null) {
            case 'delivered':
            case 'read':
                if ($log->status !== 'delivered') {
                    $log->update(['status' => 'delivered', 'delivered_at' => $at, 'error' => null,
                        'response' => 'WhatsApp reported the message as '.$status['status'].'.']);
                } elseif ($status['status'] === 'read') {
                    $log->update(['response' => 'WhatsApp reported the message as read.']);
                }
                break;
            case 'failed':
                if ($log->status !== 'delivered') {
                    $e = $status['errors'][0] ?? [];
                    $detail = trim('(#'.($e['code'] ?? '?').') '.($e['title'] ?? $e['message'] ?? 'Failed').' '.($e['error_data']['details'] ?? ''));
                    $log->update(['status' => 'failed', 'error' => mb_substr('WhatsApp delivery failed: '.$detail, 0, 500), 'response' => 'Failure reported by webhook.']);
                }
                break;
            case 'sent':
                if (in_array($log->status, ['queued', 'sending'], true)) {
                    $log->update(['status' => 'accepted']);
                }
                break;
        }
    }
}
