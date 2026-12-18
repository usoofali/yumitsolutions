<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 20px; font-weight: bold; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #f1f5f9; font-size: 11px; text-transform: uppercase; }
        .right { text-align: right; }
        .totals { width: 45%; margin-left: auto; margin-top: 16px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $company['company_name'] }} — INVOICE</div>
        <div>{{ $company['email'] }} | {{ $company['phone'] }} | {{ $company['address'] }}</div>
    </div>

    <p>
        <strong>Invoice #:</strong> {{ $invoice->invoice_number }}<br>
        <strong>Status:</strong> {{ strtoupper(str_replace('_', ' ', $invoice->status)) }}<br>
        <strong>Invoice Date:</strong> {{ $invoice->invoice_date->format('d M Y') }}<br>
        @if($invoice->due_date)
            <strong>Due Date:</strong> {{ $invoice->due_date->format('d M Y') }}<br>
        @endif
        <strong>Billed To:</strong> {{ $invoice->client->name }} ({{ $invoice->client->client_code }})
    </p>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="right">Qty</th>
                <th class="right">Unit Price ({{ $invoice->currency }})</th>
                <th class="right">Total ({{ $invoice->currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ number_format((float)$item->quantity, 2) }}</td>
                    <td class="right">{{ number_format((float)$item->unit_price, 2) }}</td>
                    <td class="right">{{ number_format((float)$item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->subtotal, 2) }}</td></tr>
        @if((float)$invoice->discount_amount > 0)
            <tr><td>Discount</td><td class="right">- {{ $invoice->currency }} {{ number_format((float)$invoice->discount_amount, 2) }}</td></tr>
        @endif
        <tr><td>Tax ({{ $invoice->tax_rate }}%)</td><td class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->tax_amount, 2) }}</td></tr>
        <tr><th>Total Payable</th><th class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->total_payable, 2) }}</th></tr>
        <tr><td>Amount Paid</td><td class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->amount_paid, 2) }}</td></tr>
        <tr><th>Outstanding Balance</th><th class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->outstanding_balance, 2) }}</th></tr>
    </table>

    @if($invoice->payment_instructions)
        <p><strong>Payment Instructions:</strong> {{ $invoice->payment_instructions }}</p>
    @endif
</body>
</html>
