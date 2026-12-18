<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED' }} — Official Letterhead</title>
    <style>
        @page { margin: 28px 36px 55px 36px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; }
        .ref-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
        }
        .ref-bar td {
            padding: 8px 12px;
            font-size: 10px;
            color: #334155;
            border-right: 1px solid #E2E8F0;
        }
        .ref-bar td:last-child { border-right: none; }
        .footer {
            position: fixed;
            bottom: -36px;
            left: 0;
            right: 0;
            border-top: 2px solid #F97316;
            padding-top: 6px;
            font-size: 9px;
            color: #64748B;
            text-align: center;
        }
    </style>
</head>
<body>
    @include('pdf._letterhead', ['company' => $company, 'documentType' => ''])

    <table class="ref-bar">
        <tr>
            <td style="width: 34%;"><strong>Our Ref:</strong> {{ $ourRef ?: '______________________' }}</td>
            <td style="width: 34%;"><strong>Your Ref:</strong> {{ $yourRef ?: '______________________' }}</td>
            <td style="width: 32%;"><strong>Date:</strong> {{ $letterDate ?: '__________________' }}</td>
        </tr>
    </table>

    <div style="min-height: 620px;"></div>

    <div class="footer">
        <strong style="color: #0F172A;">{{ strtoupper($company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED') }}</strong>
        @if(!empty($company['rc_number']))
            &nbsp;|&nbsp; RC: {{ $company['rc_number'] }}
        @endif
        &nbsp;|&nbsp; {{ $company['address'] }}
        &nbsp;|&nbsp; {{ $company['phone'] }} &nbsp;|&nbsp; {{ $company['email'] }}
    </div>
</body>
</html>
