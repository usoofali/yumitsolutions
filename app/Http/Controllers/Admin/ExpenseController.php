<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\Finance\DocumentNumberGenerator;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $categoryId = $request->integer('category_id');

        $expenses = Expense::query()
            ->with(['category:id,name', 'recorder:id,name'])
            ->when($categoryId > 0, fn ($q) => $q->where('expense_category_id', $categoryId))
            ->latest('expense_date')
            ->paginate(15)
            ->withQueryString();

        $categories = ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return Inertia::render('admin/expenses/Index', [
            'expenses' => $expenses,
            'categories' => $categories,
            'filters' => ['category_id' => $categoryId ?: ''],
        ]);
    }

    public function store(Request $request, DocumentNumberGenerator $numberGenerator): RedirectResponse
    {
        $validated = $request->validate([
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(['bank_transfer', 'cash', 'card', 'other'])],
            'vendor' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'receipt_file' => ['nullable', 'file', 'max:5120'],
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt_file')) {
            $receiptPath = $request->file('receipt_file')?->store('receipts', 'local');
        }

        $expense = Expense::query()->create([
            'expense_reference' => $numberGenerator->next('EXP'),
            'expense_category_id' => $validated['expense_category_id'],
            'description' => $validated['description'],
            'amount' => number_format((float) $validated['amount'], 2, '.', ''),
            'currency' => $validated['currency'],
            'expense_date' => $validated['expense_date'],
            'payment_method' => $validated['payment_method'],
            'vendor' => $validated['vendor'] ?? null,
            'receipt_path' => $receiptPath,
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => Auth::id(),
        ]);

        AuditLogger::log('expense.recorded', $expense, [
            'expense_reference' => $expense->expense_reference,
            'amount' => $expense->amount,
            'currency' => $expense->currency,
        ]);

        return back()->with('success', "Expense {$expense->expense_reference} recorded.");
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(['bank_transfer', 'cash', 'card', 'other'])],
            'vendor' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $expense->update([
            'expense_category_id' => $validated['expense_category_id'],
            'description' => $validated['description'],
            'amount' => number_format((float) $validated['amount'], 2, '.', ''),
            'currency' => $validated['currency'],
            'expense_date' => $validated['expense_date'],
            'payment_method' => $validated['payment_method'],
            'vendor' => $validated['vendor'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLogger::log('expense.updated', $expense, [
            'expense_reference' => $expense->expense_reference,
            'amount' => $expense->amount,
            'currency' => $expense->currency,
        ]);

        return back()->with('success', "Expense {$expense->expense_reference} updated.");
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $ref = $expense->expense_reference;
        $expense->delete();

        AuditLogger::log('expense.deleted', $expense, ['expense_reference' => $ref]);

        return back()->with('success', "Expense {$ref} deleted.");
    }
}
