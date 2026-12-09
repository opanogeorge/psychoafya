@php
    $clinic = config('psychoafia.name');
    $logo = config('psychoafia.branding.logo') ? \Illuminate\Support\Facades\Storage::disk('public')->url(config('psychoafia.branding.logo')) : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f1ea;font-family:Arial,Helvetica,sans-serif;color:#334155;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ea;padding:32px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;">
                <tr>
                    <td style="background:#1f4d47;padding:22px 32px;">
                        @if ($logo)
                            <img src="{{ $logo }}" alt="{{ $clinic }}" height="40" style="display:block;height:40px;">
                        @else
                            <span style="font-family:Raleway,Arial,Helvetica,sans-serif;font-size:22px;font-weight:600;color:#ffffff;">{{ $clinic }}</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;font-size:15px;line-height:1.65;">
                        {!! nl2br(e($body)) !!}

                        @if (! empty($table['rows']))
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 4px;border-collapse:collapse;font-size:13px;">
                                <tr>
                                    @foreach ($table['head'] ?? [] as $h)
                                        <th align="left" style="background:#eef5f3;color:#1f4d47;padding:8px 10px;border-bottom:2px solid #cfe3de;">{{ $h }}</th>
                                    @endforeach
                                </tr>
                                @foreach ($table['rows'] as $row)
                                    <tr>
                                        @foreach ($row as $i => $cell)
                                            <td valign="top" style="padding:8px 10px;border-bottom:1px solid #e2e8f0;{{ $i === 0 ? 'font-weight:bold;color:#0f172a;' : '' }}">{{ $cell ?: '—' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        @if (! empty($actionUrl))
                            <p style="margin:28px 0 4px;">
                                <a href="{{ $actionUrl }}" style="display:inline-block;background:#1f4d47;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:bold;">{{ $actionText ?: 'Open' }}</a>
                            </p>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 32px;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;line-height:1.6;">
                        {{ $clinic }} · {{ config('psychoafia.contact.phone') }} · {{ config('psychoafia.contact.email') }}<br>
                        In an emergency call 999 / 112 or Kenya Red Cross 1199 (24/7).
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
