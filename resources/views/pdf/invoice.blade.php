<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_number }}</title>
    @include('pdf._pdf-styles')
</head>
<body>
    @include('pdf._letterhead', ['company' => $company, 'documentType' => 'Invoice'])

    <table class="info-grid">
        <tr>
            <td class="info-box">
                <div class="info-label">Billed To</div>
                <div class="info-title">{{ $invoice->client->name }}</div>
                <div style="font-size: 9.5px; color: #475569;">
                    @if($invoice->client->email) Email: {{ $invoice->client->email }}<br> @endif
                    @if($invoice->client->phone) Tel: {{ $invoice->client->phone }} @endif
                </div>
            </td>
            <td class="info-spacer"></td>
            <td class="info-box">
                <div class="info-label">Invoice Summary</div>
                <table class="meta-table">
                    <tr><td class="label">Invoice #</td><td class="val">{{ $invoice->invoice_number }}</td></tr>
                    <tr><td class="label">Invoice Date</td><td class="val">{{ $invoice->invoice_date->format('d M Y') }}</td></tr>
                    @if($invoice->due_date)
                        <tr><td class="label">Due Date</td><td class="val">{{ $invoice->due_date->format('d M Y') }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Description</th>
                <th class="right" style="width: 70px;">Qty</th>
                <th class="right" style="width: 120px;">Unit Price ({{ $invoice->currency }})</th>
                <th class="right" style="width: 125px;">Total ({{ $invoice->currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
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
            <tr><td>Subtotal</td><td class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->subtotal, 2) }}</td></tr>
            @if((float)$invoice->discount_amount > 0)
                <tr><td>Discount</td><td class="right">- {{ $invoice->currency }} {{ number_format((float)$invoice->discount_amount, 2) }}</td></tr>
            @endif
            <tr><td>Tax ({{ $invoice->tax_rate }}%)</td><td class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->tax_amount, 2) }}</td></tr>
            <tr class="grand"><td>Total Payable</td><td class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->total_payable, 2) }}</td></tr>
            <tr><td>Amount Paid</td><td class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->amount_paid, 2) }}</td></tr>
            <tr class="balance"><td>Outstanding Balance</td><td class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->outstanding_balance, 2) }}</td></tr>
        </table>
    </div>

    @if($invoice->bankAccount)
        <div class="callout" style="border-left: 3px solid #0f172a;">
            <strong>Bank Payment Details ({{ $invoice->bankAccount->currency }})</strong>
            <table style="width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 9.5px;">
                @foreach($invoice->bankAccount->detailLines() as $item)
                    <tr>
                        <td style="width: 130px; padding: 2px 0; color: #64748b; border: none;">{{ $item['label'] }}:</td>
                        <td style="padding: 2px 0; color: #0f172a; font-weight: bold; border: none;">{{ $item['value'] }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    @if($invoice->payment_instructions)
        <div class="callout">
            <strong>Payment Instructions</strong>
            {{ $invoice->payment_instructions }}
        </div>
    @endif

    <div class="pdf-footer">
        <strong style="color: #0f172a;">{{ strtoupper($company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED') }}</strong>
        @if(!empty($company['rc_number'])) &nbsp;|&nbsp; RC: {{ $company['rc_number'] }} @endif
        &nbsp;|&nbsp; {{ $company['address'] }}
    </div>
</body>
</html>
