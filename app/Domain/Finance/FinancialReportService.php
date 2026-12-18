<?php

namespace App\Domain\Finance;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;

class FinancialReportService
{
    /**
     * Build operational financial summary keeping Invoiced Value, Cash Received,
     * Outstanding Receivables, and Expenses strictly separate per currency.
     *
     * @return array<string, mixed>
     */
    public function summary(
        ?string $from = null,
        ?string $to = null,
        ?int $clientId = null,
        string $currency = 'NGN',
    ): array {
        $invoiceQuery = Invoice::query()
            ->where('currency', $currency)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->when($from !== null && $from !== '', fn ($q) => $q->whereDate('invoice_date', '>=', $from))
            ->when($to !== null && $to !== '', fn ($q) => $q->whereDate('invoice_date', '<=', $to))
            ->when($clientId !== null, fn ($q) => $q->where('client_id', $clientId));

        $paymentQuery = Payment::query()
            ->where('currency', $currency)
            ->when($from !== null && $from !== '', fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to !== null && $to !== '', fn ($q) => $q->whereDate('payment_date', '<=', $to))
            ->when($clientId !== null, fn ($q) => $q->where('client_id', $clientId));

        $expenseQuery = Expense::query()
            ->where('currency', $currency)
            ->when($from !== null && $from !== '', fn ($q) => $q->whereDate('expense_date', '>=', $from))
            ->when($to !== null && $to !== '', fn ($q) => $q->whereDate('expense_date', '<=', $to));

        $totalInvoiced = (float) (clone $invoiceQuery)->sum('total_payable');
        $outstandingReceivables = (float) (clone $invoiceQuery)->sum('outstanding_balance');
        $cashReceived = (float) (clone $paymentQuery)->sum('amount');
        $totalExpenses = (float) (clone $expenseQuery)->sum('amount');

        return [
            'currency' => $currency,
            'total_invoiced' => number_format($totalInvoiced, 2, '.', ''),
            'cash_received' => number_format($cashReceived, 2, '.', ''),
            'outstanding_receivables' => number_format($outstandingReceivables, 2, '.', ''),
            'total_expenses' => number_format($totalExpenses, 2, '.', ''),
            'net_cash_flow' => number_format($cashReceived - $totalExpenses, 2, '.', ''),
            'invoice_counts' => [
                'paid' => (clone $invoiceQuery)->where('status', 'paid')->count(),
                'partially_paid' => (clone $invoiceQuery)->where('status', 'partially_paid')->count(),
                'overdue' => (clone $invoiceQuery)->where('status', 'overdue')->count(),
                'issued' => (clone $invoiceQuery)->where('status', 'issued')->count(),
            ],
            'expenses_by_category' => Expense::query()
                ->join('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
                ->where('expenses.currency', $currency)
                ->when($from !== null && $from !== '', fn ($q) => $q->whereDate('expenses.expense_date', '>=', $from))
                ->when($to !== null && $to !== '', fn ($q) => $q->whereDate('expenses.expense_date', '<=', $to))
                ->selectRaw('expense_categories.name as category, SUM(expenses.amount) as total')
                ->groupBy('expense_categories.name')
                ->get(),
        ];
    }
}
