<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Summary ({{ $summary['currency'] }})</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
        table.items th, table.items td { border: 1px solid #CBD5E1; padding: 8px; text-align: left; }
        table.items th { background: #0F172A; color: #FFFFFF; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; }
    </style>
</head>
<body>
    @include('pdf._letterhead', ['company' => $company, 'documentType' => "Financial Summary ({$summary['currency']})"])

    @if($from || $to)
        <p><strong>Period:</strong> {{ $from ?: 'Start' }} to {{ $to ?: 'Present' }}</p>
    @endif

    <table class="items">
        <tr><th>Metric</th><th class="right">Amount ({{ $summary['currency'] }})</th></tr>
        <tr><td>Total Invoiced Value</td><td class="right">{{ number_format((float)$summary['total_invoiced'], 2) }}</td></tr>
        <tr><td>Cash Received</td><td class="right">{{ number_format((float)$summary['cash_received'], 2) }}</td></tr>
        <tr><td>Outstanding Receivables</td><td class="right">{{ number_format((float)$summary['outstanding_receivables'], 2) }}</td></tr>
        <tr><td>Recorded Operational Expenses</td><td class="right">{{ number_format((float)$summary['total_expenses'], 2) }}</td></tr>
        <tr><th>Net Cash Flow (Cash Received - Expenses)</th><th class="right">{{ number_format((float)$summary['net_cash_flow'], 2) }}</th></tr>
    </table>
</body>
</html>
