@php
    $logoFile = public_path('images/yum-logo.png');
    $logoDataUri = file_exists($logoFile)
        ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoFile))
        : null;
@endphp
<div style="border-top: 5px solid #F97316; border-bottom: 2px solid #0F172A; padding: 12px 0 14px 0; margin-bottom: 18px;">
    <table style="width: 100%; border-collapse: collapse; border: none;">
        <tr>
            <td style="width: 78px; vertical-align: middle; border: none; padding: 0;">
                @if($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="YUM IT Logo" style="width: 68px; height: auto;">
                @endif
            </td>
            <td style="vertical-align: middle; border: none; padding: 0 10px;">
                <div style="font-size: 18px; font-weight: bold; color: #0F172A; letter-spacing: 0.4px;">
                    {{ strtoupper($company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED') }}
                </div>
                <div style="font-size: 11px; font-style: italic; color: #EA580C; font-weight: bold; margin-top: 2px;">
                    {{ $company['tagline'] ?? 'Smart Solutions, Bold Innovations' }}
                </div>
                <div style="font-size: 10px; color: #475569; margin-top: 4px; line-height: 1.4;">
                    {{ $company['phone'] ?? '+234 816 776 8410' }} &nbsp;|&nbsp; {{ $company['email'] ?? 'yumitsolutions@gmail.com' }}<br>
                    {{ $company['address'] ?? 'No. 10 Dan Sarki Plaza, Opp. Mallam Yahaya Gusau, Federal Secretariat, Gusau, Zamfara State.' }}
                </div>
            </td>
            <td style="width: 130px; vertical-align: top; text-align: right; border: none; padding: 0;">
                @if(!empty($company['rc_number']))
                    <span style="display: inline-block; background: #0F172A; color: #FFFFFF; font-size: 10px; font-weight: bold; padding: 4px 8px; border-radius: 4px;">
                        RC: {{ $company['rc_number'] }}
                    </span>
                @endif
                @if(!empty($documentType))
                    <div style="margin-top: 8px; font-size: 13px; font-weight: bold; color: #F97316; text-transform: uppercase;">
                        {{ $documentType }}
                    </div>
                @endif
            </td>
        </tr>
    </table>
</div>
