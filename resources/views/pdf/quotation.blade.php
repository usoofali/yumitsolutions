<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $quotation->quotation_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; }
        .meta { margin-bottom: 18px; line-height: 1.6; }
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
    @include('pdf._letterhead', ['company' => $company, 'documentType' => 'Quotation'])

    <div class="meta">
        <strong>Quotation #:</strong> {{ $quotation->quotation_number }}<br>
        <strong>Date:</strong> {{ $quotation->quotation_date->format('d M Y') }}<br>
        @if($quotation->valid_until)
            <strong>Valid Until:</strong> {{ $quotation->valid_until->format('d M Y') }}<br>
        @endif
        <strong>Client:</strong> {{ $quotation->client->name }} ({{ $quotation->client->client_code }})<br>
        @if($quotation->client->email)
            <strong>Client Email:</strong> {{ $quotation->client->email }}
        @endif
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Description</th>
                <th class="right">Qty</th>
                <th class="right">Unit Price ({{ $quotation->currency }})</th>
                <th class="right">Line Total ({{ $quotation->currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $item)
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
        <tr><td>Subtotal</td><td class="right">{{ $quotation->currency }} {{ number_format((float)$quotation->subtotal, 2) }}</td></tr>
        @if((float)$quotation->discount_amount > 0)
            <tr><td>Discount</td><td class="right">- {{ $quotation->currency }} {{ number_format((float)$quotation->discount_amount, 2) }}</td></tr>
        @endif
        <tr><td>Tax ({{ $quotation->tax_rate }}%)</td><td class="right">{{ $quotation->currency }} {{ number_format((float)$quotation->tax_amount, 2) }}</td></tr>
        <tr><th>Grand Total</th><th class="right">{{ $quotation->currency }} {{ number_format((float)$quotation->grand_total, 2) }}</th></tr>
    </table>

    @if($quotation->payment_terms)
        <p><strong>Payment Terms:</strong> {{ $quotation->payment_terms }}</p>
    @endif
    @if($quotation->terms_and_conditions)
        <p><strong>Terms &amp; Conditions:</strong> {{ $quotation->terms_and_conditions }}</p>
    @endif
</body>
</html>
