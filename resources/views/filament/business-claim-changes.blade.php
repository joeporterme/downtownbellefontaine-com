{{-- Inline styles: the admin panel doesn't compile custom Tailwind classes. --}}
@if(empty($changes))
    <p style="font-size:14px;opacity:.75;">The details match the current listing. They only want to be connected to it.</p>
@else
    <div style="overflow-x:auto;">
        <table style="width:100%;font-size:14px;border-collapse:collapse;">
            <thead>
                <tr style="text-align:left;opacity:.65;">
                    <th style="padding:6px 16px 6px 0;font-weight:500;width:8rem;">Field</th>
                    <th style="padding:6px 16px 6px 0;font-weight:500;">On the listing now</th>
                    <th style="padding:6px 0;font-weight:500;">They submitted</th>
                </tr>
            </thead>
            <tbody>
                @foreach($changes as $row)
                    <tr style="border-top:1px solid rgba(127,127,127,.25);vertical-align:top;">
                        <td style="padding:8px 16px 8px 0;opacity:.65;">{{ $row['label'] }}</td>
                        <td style="padding:8px 16px 8px 0;opacity:.65;white-space:pre-line;overflow-wrap:anywhere;">{{ $row['current'] ?? '(empty)' }}</td>
                        <td style="padding:8px 0;font-weight:600;white-space:pre-line;overflow-wrap:anywhere;">{{ $row['submitted'] ?? '(left blank)' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
