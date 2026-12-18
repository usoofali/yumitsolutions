<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED' }} — Official Letterhead</title>
    @include('pdf._pdf-styles')
</head>
<body>
    @include('pdf._letterhead', ['company' => $company, 'documentType' => ''])

    <table class="info-grid" style="margin-bottom: 24px;">
        <tr>
            <td style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 8px 12px; font-size: 10px; width: 34%;">
                <strong style="color: #0f172a;">Our Ref:</strong> {{ $ourRef ?: '______________________' }}
            </td>
            <td style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: none; padding: 8px 12px; font-size: 10px; width: 34%;">
                <strong style="color: #0f172a;">Your Ref:</strong> {{ $yourRef ?: '______________________' }}
            </td>
            <td style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: none; padding: 8px 12px; font-size: 10px; width: 32%;">
                <strong style="color: #0f172a;">Date:</strong> {{ $letterDate ?: '__________________' }}
            </td>
        </tr>
    </table>

    <div style="min-height: 610px;"></div>

    <div class="pdf-footer">
        <strong style="color: #0f172a;">{{ strtoupper($company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED') }}</strong>
        @if(!empty($company['rc_number']))
            &nbsp;|&nbsp; RC: {{ $company['rc_number'] }}
        @endif
        &nbsp;|&nbsp; {{ $company['address'] }}
        &nbsp;|&nbsp; {{ $company['phone'] }} &nbsp;|&nbsp; {{ $company['email'] }}
    </div>
</body>
</html>
