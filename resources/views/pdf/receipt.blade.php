<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $payment->payment_reference }} Receipt</title>
    @include('pdf._pdf-styles')
</head>
<body>
    @include('pdf._letterhead', ['company' => $company, 'documentType' => 'Payment Receipt'])

    <table class="info-grid">
        <tr>
            <td class="info-box">
                <div class="info-label">Received From</div>
                <div class="info-title">{{ $payment->client->name }}</div>
                <div style="font-size: 9.5px; color: #475569;">
                    Client ID: {{ $payment->client->client_code }}<br>
                    @if($payment->client->email) Email: {{ $payment->client->email }} @endif
                </div>
            </td>
            <td class="info-spacer"></td>
            <td class="info-box">
                <div class="info-label">Receipt Details</div>
                <table class="meta-table">
                    <tr><td class="label">Receipt #</td><td class="val">{{ $payment->payment_reference }}</td></tr>
                    <tr><td class="label">Payment Date</td><td class="val">{{ $payment->payment_date->format('d M Y') }}</td></tr>
                    <tr><td class="label">Method</td><td class="val">{{ ucwords(str_replace('_', ' ', $payment->payment_method)) }}</td></tr>
                    <tr><td class="label">Amount Paid</td><td class="val" style="color: #ea580c;">{{ $payment->currency }} {{ number_format((float)$payment->amount, 2) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    @if($payment->allocations->isNotEmpty())
        <table class="items">
            <thead>
                <tr>
                    <th>Invoice Number</th>
                    <th class="right">Allocated Amount ({{ $payment->currency }})</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payment->allocations as $alloc)
                    <tr>
                        <td>{{ $alloc->invoice->invoice_number }}</td>
                        <td class="right"><strong>{{ number_format((float)$alloc->allocated_amount, 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="pdf-footer">
        <strong style="color: #0f172a;">{{ strtoupper($company['company_name'] ?? 'YUM IT SOLUTIONS LIMITED') }}</strong>
        @if(!empty($company['rc_number'])) &nbsp;|&nbsp; RC: {{ $company['rc_number'] }} @endif
        &nbsp;|&nbsp; {{ $company['address'] }}
    </div>
</body>
</html>
