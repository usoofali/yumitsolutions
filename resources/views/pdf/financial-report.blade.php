<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Summary ({{ $summary['currency'] }})</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $company['company_name'] }} — Operational Financial Summary ({{ $summary['currency'] }})</h2>
        @if($from || $to)
            <div>Period: {{ $from ?: 'Start' }} to {{ $to ?: 'Present' }}</div>
        @endif
    </div>

    <table>
        <tr><th>Metric</th><th class="right">Amount ({{ $summary['currency'] }})</th></tr>
        <tr><td>Total Invoiced Value</td><td class="right">{{ number_format((float)$summary['total_invoiced'], 2) }}</td></tr>
        <tr><td>Cash Received</td><td class="right">{{ number_format((float)$summary['cash_received'], 2) }}</td></tr>
        <tr><td>Outstanding Receivables</td><td class="right">{{ number_format((float)$summary['outstanding_receivables'], 2) }}</td></tr>
        <tr><td>Recorded Operational Expenses</td><td class="right">{{ number_format((float)$summary['total_expenses'], 2) }}</td></tr>
        <tr><th>Net Cash Flow (Cash Received - Expenses)</th><th class="right">{{ number_format((float)$summary['net_cash_flow'], 2) }}</th></tr>
    </table>
</body>
</html>
