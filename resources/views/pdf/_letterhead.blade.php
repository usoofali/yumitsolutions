@php
    $logoFile = public_path('images/yum-logo.png');
    $logoDataUri = file_exists($logoFile)
        ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoFile))
        : null;
@endphp
<div style="margin-bottom: 18px;">
    <div style="height: 5px; background: #f97316;"></div>
    <div style="background: #0f172a; color: #ffffff; padding: 14px 16px;">
        <table style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td style="width: 70px; vertical-align: middle; border: none; padding: 0;">
                    @if($logoDataUri)
                        <div style="background: #ffffff; border-radius: 6px; padding: 4px; width: 58px; text-align: center;">
                            <img src="{{ $logoDataUri }}" alt="YUM IT Logo" style="width: 54px; height: auto;">
                        </div>
                    @endif
                </td>
                <td style="vertical-align: middle; border: none; padding: 0 12px;">
                    <div style="font-size: 16px; font-weight: bold; color: #ffffff; letter-spacing: 0.5px;">
                        {{ strtoupper($company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED') }}
                    </div>
                    <div style="font-size: 10px; color: #fb923c; font-weight: bold; margin-top: 2px;">
                        {{ $company['tagline'] ?? 'Smart Solutions, Bold Innovations' }}
                    </div>
                    @if(!empty($company['rc_number']))
                        <div style="font-size: 9px; color: #cbd5e1; margin-top: 3px;">
                            CAC Registration: <strong style="color: #ffffff;">RC {{ $company['rc_number'] }}</strong>
                        </div>
                    @endif
                </td>
                <td style="width: 155px; vertical-align: middle; text-align: right; border: none; padding: 0;">
                    @if(!empty($documentType))
                        <div style="display: inline-block; background: #f97316; color: #ffffff; font-size: 12px; font-weight: bold; padding: 6px 12px; border-radius: 4px; letter-spacing: 0.8px; text-transform: uppercase;">
                            {{ $documentType }}
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>
    <div style="background: #f1f5f9; border-bottom: 1px solid #cbd5e1; padding: 6px 16px; font-size: 9px; color: #334155;">
        <strong>Tel:</strong> {{ $company['phone'] ?? '+234 816 776 8410' }}
        &nbsp;&nbsp;<span style="color: #f97316;">|</span>&nbsp;&nbsp;
        <strong>Email:</strong> {{ $company['email'] ?? 'yumitsolutions@gmail.com' }}
        &nbsp;&nbsp;<span style="color: #f97316;">|</span>&nbsp;&nbsp;
        <strong>Office:</strong> {{ $company['address'] ?? 'No. 10 Dan Sarki Plaza, Opp. Mallam Yahaya Gusau, Federal Secretariat, Gusau, Zamfara State.' }}
    </div>
</div>
