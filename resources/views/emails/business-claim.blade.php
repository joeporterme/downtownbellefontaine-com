@php
    $isClaim = $claim->isClaim();
    $changes = $isClaim ? $claim->changes() : [];
    $rows = array_filter([
        'Business' => $claim->business_name,
        'Categories' => $claim->categoryNames()->implode(', '),
        'Address' => $claim->fullAddress(),
        'Phone' => $claim->phone,
        'Email' => $claim->email,
        'Website' => $claim->website,
        'Facebook' => $claim->facebook_url,
        'Instagram' => $claim->instagram_url,
        'TikTok' => $claim->tiktok_url,
        'X' => $claim->x_url,
    ]);
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ $isClaim ? 'Listing Claim' : 'New Business Request' }}</title>
</head>
<body style="margin:0;padding:24px;background:#f3f4f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#111827;line-height:1.5;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.08);">
        <div style="background:#01434c;color:#ffffff;padding:20px 24px;">
            <p style="margin:0;font-size:13px;letter-spacing:0.05em;text-transform:uppercase;color:#fbcdb8;">Downtown Bellefontaine</p>
            <h1 style="margin:4px 0 0;font-size:20px;font-weight:700;">{{ $isClaim ? 'Someone Claimed a Listing' : 'New Business to Add' }}</h1>
        </div>
        <div style="padding:24px;">
            <p style="margin:0 0 16px;font-size:14px;color:#374151;">
                @if($isClaim)
                    {{ $claim->contact_name }} says they are the {{ strtolower(\App\Models\BusinessClaim::ROLES[$claim->contact_role] ?? 'contact') }} of
                    <strong>{{ $claim->business?->name ?? $claim->business_name }}</strong>. Nothing on the listing has changed. Review the request and update the listing if it looks right.
                @else
                    {{ $claim->contact_name }} ({{ strtolower(\App\Models\BusinessClaim::ROLES[$claim->contact_role] ?? 'contact') }}) asked to add their business to the directory.
                @endif
            </p>

            <table style="width:100%;border-collapse:collapse;font-size:14px;">
                <tr>
                    <td style="padding:6px 0;color:#6b7280;width:110px;">From</td>
                    <td style="padding:6px 0;font-weight:600;">{{ $claim->contact_name }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#6b7280;">Their email</td>
                    <td style="padding:6px 0;"><a href="mailto:{{ $claim->contact_email }}" style="color:#e25a1f;text-decoration:none;">{{ $claim->contact_email }}</a></td>
                </tr>
                @if($claim->contact_phone)
                <tr>
                    <td style="padding:6px 0;color:#6b7280;">Their phone</td>
                    <td style="padding:6px 0;">{{ $claim->contact_phone }}</td>
                </tr>
                @endif
            </table>

            @if($isClaim)
                <p style="margin:20px 0 8px;font-size:11px;letter-spacing:0.06em;text-transform:uppercase;color:#6b7280;font-weight:600;">
                    {{ count($changes) ? 'What they want changed' : 'Changes' }}
                </p>
                @if(count($changes))
                    <table style="width:100%;border-collapse:collapse;font-size:13px;">
                        @foreach($changes as $row)
                        <tr style="border-top:1px solid #e5e7eb;">
                            <td style="padding:8px 8px 8px 0;color:#6b7280;width:90px;vertical-align:top;">{{ $row['label'] }}</td>
                            <td style="padding:8px 0;vertical-align:top;">
                                <span style="color:#9ca3af;text-decoration:line-through;">{{ \Illuminate\Support\Str::limit($row['current'] ?? '(empty)', 200) }}</span><br>
                                <span style="color:#111827;">{{ \Illuminate\Support\Str::limit($row['submitted'] ?? '(removed)', 400) }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </table>
                @else
                    <p style="margin:0;font-size:14px;color:#374151;">No changes to the listing details. They only want to be connected to it.</p>
                @endif
            @else
                <table style="width:100%;border-collapse:collapse;font-size:14px;margin-top:12px;">
                    @foreach($rows as $label => $value)
                    <tr>
                        <td style="padding:6px 0;color:#6b7280;width:110px;vertical-align:top;">{{ $label }}</td>
                        <td style="padding:6px 0;word-break:break-word;">{{ $value }}</td>
                    </tr>
                    @endforeach
                </table>
                @if($claim->description)
                <div style="margin-top:16px;padding:16px;background:#f9fafb;border-left:3px solid #f3773d;border-radius:6px;">
                    <p style="margin:0;font-size:11px;letter-spacing:0.06em;text-transform:uppercase;color:#6b7280;font-weight:600;">Description</p>
                    <p style="margin:8px 0 0;white-space:pre-wrap;">{{ $claim->description }}</p>
                </div>
                @endif
            @endif

            @if($claim->hours)
            <p style="margin:16px 0 0;font-size:14px;"><span style="color:#6b7280;">Hours:</span><br><span style="white-space:pre-line;">{{ $claim->hours }}</span></p>
            @endif

            @if($claim->logo || $claim->featured_image)
            <p style="margin:16px 0 0;font-size:14px;color:#374151;">
                Images attached: {{ collect([$claim->logo ? 'logo' : null, $claim->featured_image ? 'photo' : null])->filter()->implode(' and ') }} (view them in the admin).
            </p>
            @endif

            @if($claim->notes)
            <div style="margin-top:16px;padding:16px;background:#f9fafb;border-left:3px solid #01434c;border-radius:6px;">
                <p style="margin:0;font-size:11px;letter-spacing:0.06em;text-transform:uppercase;color:#6b7280;font-weight:600;">Their note</p>
                <p style="margin:8px 0 0;white-space:pre-wrap;">{{ $claim->notes }}</p>
            </div>
            @endif

            <p style="margin:24px 0 0;">
                <a href="{{ \App\Filament\Resources\BusinessClaims\BusinessClaimResource::getUrl('edit', ['record' => $claim]) }}"
                   style="display:inline-block;background:#e25a1f;color:#ffffff;font-weight:600;font-size:14px;padding:10px 18px;border-radius:8px;text-decoration:none;">
                    Review the request
                </a>
            </p>

            <p style="margin-top:20px;font-size:12px;color:#6b7280;">
                Reply directly to this email to reach {{ $claim->contact_name }}.
            </p>
        </div>
    </div>
</body>
</html>
