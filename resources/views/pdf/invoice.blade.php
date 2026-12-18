<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td { border: 1px solid #CBD5E1; padding: 8px; text-align: left; }
        table.items th { background: #0F172A; color: #FFFFFF; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; }
        .totals { width: 45%; margin-left: auto; margin-top: 16px; border-collapse: collapse; }
        .totals td, .totals th { border: 1px solid #CBD5E1; padding: 7px 8px; }
        .totals th { background: #FFF7ED; color: #0F172A; }
    </style>
</head>
<body>
    @include('pdf._letterhead', ['company' => $company, 'documentType' => 'Invoice'])

    <p style="line-height: 1.6;">
        <strong>Invoice #:</strong> {{ $invoice->invoice_number }}<br>
        <strong>Status:</strong> {{ strtoupper(str_replace('_', ' ', $invoice->status)) }}<br>
        <strong>Invoice Date:</strong> {{ $invoice->invoice_date->format('d M Y') }}<br>
        @if($invoice->due_date)
            <strong>Due Date:</strong> {{ $invoice->due_date->format('d M Y') }}<br>
        @endif
        <strong>Billed To:</strong> {{ $invoice->client->name }} ({{ $invoice->client->client_code }})
    </p>

    <table class="items">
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
