<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $payment->payment_reference }} Receipt</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 14px; }
        table.items th, table.items td { border: 1px solid #CBD5E1; padding: 8px; text-align: left; }
        table.items th { background: #0F172A; color: #FFFFFF; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; }
    </style>
</head>
<body>
    @include('pdf._letterhead', ['company' => $company, 'documentType' => 'Payment Receipt'])

    <p style="line-height: 1.6;">
        <strong>Receipt Reference:</strong> {{ $payment->payment_reference }}<br>
        <strong>Payment Date:</strong> {{ $payment->payment_date->format('d M Y') }}<br>
        <strong>Received From:</strong> {{ $payment->client->name }} ({{ $payment->client->client_code }})<br>
        <strong>Method:</strong> {{ ucwords(str_replace('_', ' ', $payment->payment_method)) }}<br>
        <strong>Amount Received:</strong> {{ $payment->currency }} {{ number_format((float)$payment->amount, 2) }}<br>
        @if($payment->transaction_reference)
            <strong>Transaction Ref:</strong> {{ $payment->transaction_reference }}
        @endif
    </p>

    @if($payment->allocations->isNotEmpty())
        <h3>Invoice Allocations</h3>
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
                        <td class="right">{{ number_format((float)$alloc->allocated_amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
