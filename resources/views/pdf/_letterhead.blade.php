@php
    $logoFile = public_path('images/yum-logo.png');
    $logoDataUri = file_exists($logoFile)
        ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoFile))
        : null;
    $hasRefRow = !empty($showRefRow);
@endphp
<div style="margin-bottom: 18px; border: 1px solid #e2e8f0; border-bottom: 3px solid #0f172a;">
    <div style="height: 5px; background: #f97316;"></div>
    <div style="background: #ffffff; color: #0f172a; padding: 14px 16px;">
        <table style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td style="width: 92px; vertical-align: middle; border: none; padding: 0;">
                    @if($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="YUM IT Logo" style="width: 82px; height: auto; display: block;">
                    @endif
                </td>
                <td style="vertical-align: middle; border: none; padding: 0 12px;">
                    <div style="font-size: 18px; font-weight: 800; color: #0f172a; letter-spacing: 0.6px; line-height: 1.2;">
                        <strong>{{ strtoupper($company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED') }}</strong>
                    </div>
                    <div style="font-size: 10.5px; color: #ea580c; font-weight: bold; margin-top: 3px;">
                        {{ $company['tagline'] ?? 'Smart Solutions, Bold Innovations' }}
                    </div>
                    @if(!empty($company['rc_number']))
                        <div style="font-size: 9px; color: #475569; margin-top: 3px;">
                            RC: <strong style="color: #0f172a;">{{ $company['rc_number'] }}</strong>
                        </div>
                    @endif
                </td>
                <td style="width: 155px; vertical-align: middle; text-align: right; border: none; padding: 0;">
                    @if(!empty($documentType))
                        <div style="display: inline-block; background: #0f172a; color: #ffffff; font-size: 12px; font-weight: bold; padding: 6px 12px; border-radius: 4px; letter-spacing: 0.8px; text-transform: uppercase;">
                            {{ $documentType }}
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>
    <div style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 7px 16px; font-size: 9px; color: #334155;">
        <div>
            <strong style="color: #0f172a;">Tel:</strong> {{ $company['phone'] ?? '+234 816 776 8410' }}
            &nbsp;&nbsp;<span style="color: #f97316;">|</span>&nbsp;&nbsp;
            <strong style="color: #0f172a;">Email:</strong> {{ $company['email'] ?? 'yumitsolutions@gmail.com' }}
            &nbsp;&nbsp;<span style="color: #f97316;">|</span>&nbsp;&nbsp;
            <strong style="color: #0f172a;">Office:</strong> {{ $company['address'] ?? 'No. 10 Dan Sarki Plaza, Opp. Mallam Yahaya Gusau, Federal Secretariat, Gusau, Zamfara State.' }}
        </div>
        @if($hasRefRow)
            <div style="margin-top: 8px;">
                <table style="width: 100%; border-collapse: collapse; border: none;">
                    <tr>
                        <td style="font-size: 9.5px; color: #334155; width: 34%; border: none; padding: 0;">
                            <strong style="color: #0f172a;">Our Ref:</strong> {{ $ourRef ?: '______________________' }}
                        </td>
                        <td style="font-size: 9.5px; color: #334155; width: 34%; border: none; padding: 0;">
                            <strong style="color: #0f172a;">Your Ref:</strong> {{ $yourRef ?: '______________________' }}
                        </td>
                        <td style="font-size: 9.5px; color: #334155; width: 32%; text-align: right; border: none; padding: 0;">
                            <strong style="color: #0f172a;">Date:</strong> {{ $letterDate ?: '__________________' }}
                        </td>
                    </tr>
                </table>
            </div>
        @endif
    </div>
</div>
