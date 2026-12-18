<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $quotation->quotation_number }}</title>
    @include('pdf._pdf-styles')
</head>
<body>
    @include('pdf._letterhead', ['company' => $company, 'documentType' => 'Quotation'])

    <table class="info-grid">
        <tr>
            <td class="info-box">
                <div class="info-label">Prepared For</div>
                <div class="info-title">{{ $quotation->client->name }}</div>
                <div style="font-size: 9.5px; color: #475569;">
                    Client ID: {{ $quotation->client->client_code }}<br>
                    @if($quotation->client->email) Email: {{ $quotation->client->email }}<br> @endif
                    @if($quotation->client->phone) Tel: {{ $quotation->client->phone }} @endif
                </div>
            </td>
            <td class="info-spacer"></td>
            <td class="info-box">
                <div class="info-label">Quotation Details</div>
                <table class="meta-table">
                    <tr><td class="label">Quotation #</td><td class="val">{{ $quotation->quotation_number }}</td></tr>
                    <tr><td class="label">Issue Date</td><td class="val">{{ $quotation->quotation_date->format('d M Y') }}</td></tr>
                    @if($quotation->valid_until)
                        <tr><td class="label">Valid Until</td><td class="val">{{ $quotation->valid_until->format('d M Y') }}</td></tr>
                    @endif
                    <tr><td class="label">Status</td><td class="val"><span class="status-pill">{{ strtoupper($quotation->status) }}</span></td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Description</th>
                <th class="right" style="width: 70px;">Qty</th>
                <th class="right" style="width: 120px;">Unit Price ({{ $quotation->currency }})</th>
                <th class="right" style="width: 125px;">Line Total ({{ $quotation->currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ number_format((float)$item->quantity, 2) }}</td>
                    <td class="right">{{ number_format((float)$item->unit_price, 2) }}</td>
                    <td class="right"><strong>{{ number_format((float)$item->line_total, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals-wrap">
        <table class="totals">
            <tr><td>Subtotal</td><td class="right">{{ $quotation->currency }} {{ number_format((float)$quotation->subtotal, 2) }}</td></tr>
            @if((float)$quotation->discount_amount > 0)
                <tr><td>Discount</td><td class="right">- {{ $quotation->currency }} {{ number_format((float)$quotation->discount_amount, 2) }}</td></tr>
            @endif
            <tr><td>Tax ({{ $quotation->tax_rate }}%)</td><td class="right">{{ $quotation->currency }} {{ number_format((float)$quotation->tax_amount, 2) }}</td></tr>
            <tr class="grand"><td>Grand Total</td><td class="right">{{ $quotation->currency }} {{ number_format((float)$quotation->grand_total, 2) }}</td></tr>
        </table>
    </div>

    @if($quotation->payment_terms)
        <div class="callout">
            <strong>Payment Terms</strong>
            {{ $quotation->payment_terms }}
        </div>
    @endif
    @if($quotation->terms_and_conditions)
        <div class="callout">
            <strong>Terms &amp; Conditions</strong>
            {{ $quotation->terms_and_conditions }}
        </div>
    @endif

    <div class="pdf-footer">
        <strong style="color: #0f172a;">{{ strtoupper($company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED') }}</strong>
        @if(!empty($company['rc_number'])) &nbsp;|&nbsp; RC: {{ $company['rc_number'] }} @endif
        &nbsp;|&nbsp; {{ $company['address'] }}
    </div>
</body>
</html>
