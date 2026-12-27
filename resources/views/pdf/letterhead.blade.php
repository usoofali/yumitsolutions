<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED' }} — Official Letterhead</title>
    @include('pdf._pdf-styles')
</head>
<body>
    @include('pdf._letterhead', [
        'company' => $company,
        'documentType' => '',
        'showRefRow' => true,
        'ourRef' => $ourRef,
        'yourRef' => $yourRef,
        'letterDate' => $letterDate,
    ])

    <div style="min-height: 620px;"></div>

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
