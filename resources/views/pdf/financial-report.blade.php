<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Summary ({{ $summary['currency'] }})</title>
    @include('pdf._pdf-styles')
</head>
<body>
    @include('pdf._letterhead', ['company' => $company, 'documentType' => "Financial Summary ({$summary['currency']})"])

    @if($from || $to)
        <div class="callout" style="margin-top: 0; margin-bottom: 14px;">
            <strong>Reporting Period</strong>
            {{ $from ?: 'Start' }} to {{ $to ?: 'Present' }}
        </div>
    @endif

    <table class="items">
        <thead>
            <tr>
                <th>Financial Metric</th>
                <th class="right">Amount ({{ $summary['currency'] }})</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Total Invoiced Value</td><td class="right">{{ number_format((float)$summary['total_invoiced'], 2) }}</td></tr>
            <tr><td>Cash Received</td><td class="right">{{ number_format((float)$summary['cash_received'], 2) }}</td></tr>
            <tr><td>Outstanding Receivables</td><td class="right">{{ number_format((float)$summary['outstanding_receivables'], 2) }}</td></tr>
            <tr><td>Recorded Operational Expenses</td><td class="right">{{ number_format((float)$summary['total_expenses'], 2) }}</td></tr>
            <tr style="background: #fff7ed; font-weight: bold;">
                <td style="color: #0f172a;">Net Cash Flow (Cash Received - Expenses)</td>
                <td class="right" style="color: #c2410c;">{{ number_format((float)$summary['net_cash_flow'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="pdf-footer">
        <strong style="color: #0f172a;">{{ strtoupper($company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED') }}</strong>
        @if(!empty($company['rc_number'])) &nbsp;|&nbsp; RC: {{ $company['rc_number'] }} @endif
        &nbsp;|&nbsp; {{ $company['address'] }}
    </div>
</body>
</html>
