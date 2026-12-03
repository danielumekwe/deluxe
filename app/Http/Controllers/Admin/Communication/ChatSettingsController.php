<?php

namespace App\Http\Controllers\Admin\Communication;

use App\Http\Controllers\Controller;
use App\Models\IntegrationAudit;
use App\Support\ChatAvailability;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChatSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.communication.chat.settings');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'chat_enabled' => ['boolean'],
            'chat_welcome' => ['required', 'string', 'max:300'],
            'chat_greeting' => ['nullable', 'string', 'max:300'],
            'chat_offline_message' => ['required', 'string', 'max:300'],
            'chat_availability' => ['required', Rule::in(array_keys(ChatAvailability::MODES))],
            'chat_days' => ['array'],
            'chat_days.*' => ['integer', 'between:1,7'],
            'chat_open_time' => ['required', 'date_format:H:i'],
            'chat_close_time' => ['required', 'date_format:H:i', 'different:chat_open_time'],
            'chat_timezone' => ['required', 'timezone:all'],
            'chat_require_name' => ['boolean'],
            'chat_require_email' => ['boolean'],
            'chat_require_phone' => ['boolean'],
            'chat_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'chat_position' => ['required', Rule::in(array_keys(WhatsApp::POSITIONS))],
            'chat_poll_seconds' => ['required', 'integer', 'between:3,60'],
            'chat_retention_days' => ['required', 'integer', 'between:7,3650'],
        ]);

        foreach (['chat_enabled', 'chat_require_name', 'chat_require_email', 'chat_require_phone'] as $flag) {
            $data[$flag] = $request->boolean($flag) ? '1' : '0';
        }
        $data['chat_days'] = array_values(array_unique(array_map('intval', $data['chat_days'] ?? [])));
        sort($data['chat_days']);
        $data['chat_greeting'] ??= '';

        IntegrationAudit::saveSettings('chat', $data);

        return back()->with('success', 'Live chat settings saved.');
    }
}
