@php($s = fn ($k) => \App\Models\Setting::get($k))
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $s('company_name') }}</title></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Helvetica,Arial,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 12px;">
    <tr><td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr><td style="background:#0a0f1c;padding:20px 28px;">
                <table role="presentation" cellpadding="0" cellspacing="0"><tr>
                    <td style="width:32px;height:32px;background:#ea580c;border-radius:8px;"></td>
                    <td style="padding-left:10px;color:#ffffff;font-size:18px;font-weight:bold;">{{ $s('company_name') }}</td>
                </tr></table>
            </td></tr>
            <tr><td style="height:4px;background:#ea580c;"></td></tr>
            <tr><td style="padding:28px;font-size:15px;line-height:1.6;color:#334155;">{!! $body !!}</td></tr>
            <tr><td style="padding:20px 28px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;line-height:1.6;">
                {{ $s('company_name') }} · {{ $s('company_address') }}<br>
                {{ $s('company_phone') }} · {{ $s('company_email') }}
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
