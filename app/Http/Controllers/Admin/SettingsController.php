<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\Settings\CompanySettingsService;
use App\Http\Controllers\Controller;
use App\Models\CompanyBankAccount;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(CompanySettingsService $settingsService): Response
    {
        $bankAccounts = CompanyBankAccount::query()
            ->orderBy('currency')
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        return Inertia::render('admin/settings/Index', [
            'settings' => $settingsService->all(),
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function update(Request $request, CompanySettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'rc_number' => ['nullable', 'string', 'max:50'],
            'tagline' => ['required', 'string', 'max:250'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:50'],
            'whatsapp_number' => ['nullable', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:300'],
            'website_url' => ['nullable', 'url', 'max:200'],
            'default_currency' => ['required', 'string', 'in:NGN,USD'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'quotation_prefix' => ['required', 'string', 'max:20'],
            'quotation_validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'invoice_payment_terms' => ['nullable', 'string', 'max:1000'],
            'meta_title' => ['nullable', 'string', 'max:220'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'logo_file' => ['nullable', 'image', 'max:2048'],
        ]);

        $items = [
            'company_name' => ['group' => 'general', 'value' => $validated['company_name']],
            'rc_number' => ['group' => 'general', 'value' => $validated['rc_number'] ?? ''],
            'tagline' => ['group' => 'general', 'value' => $validated['tagline']],
            'email' => ['group' => 'contact', 'value' => $validated['email']],
            'phone' => ['group' => 'contact', 'value' => $validated['phone']],
            'whatsapp_number' => ['group' => 'contact', 'value' => $validated['whatsapp_number'] ?? ''],
            'address' => ['group' => 'contact', 'value' => $validated['address']],
            'website_url' => ['group' => 'general', 'value' => $validated['website_url'] ?? ''],
            'default_currency' => ['group' => 'finance', 'value' => $validated['default_currency']],
            'default_tax_rate' => ['group' => 'finance', 'value' => (string) $validated['default_tax_rate']],
            'invoice_prefix' => ['group' => 'finance', 'value' => $validated['invoice_prefix']],
            'quotation_prefix' => ['group' => 'finance', 'value' => $validated['quotation_prefix']],
            'quotation_validity_days' => ['group' => 'finance', 'value' => (string) $validated['quotation_validity_days']],
            'invoice_payment_terms' => ['group' => 'finance', 'value' => $validated['invoice_payment_terms'] ?? ''],
            'meta_title' => ['group' => 'seo', 'value' => $validated['meta_title'] ?? ''],
            'meta_description' => ['group' => 'seo', 'value' => $validated['meta_description'] ?? ''],
        ];

        if ($request->hasFile('logo_file')) {
            $path = $request->file('logo_file')?->store('branding', 'public');
            if ($path !== null) {
                $items['logo_path'] = ['group' => 'general', 'value' => $path];
            }
        }

        $settingsService->setMany($items);

        AuditLogger::log('settings.updated', null, ['keys' => array_keys($items)]);

        return back()->with('success', 'Company settings saved.');
    }

    public function letterheadPdf(Request $request, CompanySettingsService $settingsService): HttpResponse
    {
        $pdf = Pdf::loadView('pdf.letterhead', [
            'company' => $settingsService->all(),
            'ourRef' => $request->string('our_ref')->toString(),
            'yourRef' => $request->string('your_ref')->toString(),
            'letterDate' => $request->string('date')->toString(),
        ]);

        return $pdf->download('YUM-Official-Letterhead.pdf');
    }

    public function storeBankAccount(Request $request): RedirectResponse
    {
        $validated = $this->validateBankAccount($request);

        $account = DB::transaction(function () use ($validated): CompanyBankAccount {
            if ($validated['is_default']) {
                CompanyBankAccount::query()
                    ->where('currency', $validated['currency'])
                    ->update(['is_default' => false]);
            }

            return CompanyBankAccount::query()->create($validated);
        });

        AuditLogger::log('bank_account.created', $account, [
            'bank_name' => $account->bank_name,
            'currency' => $account->currency,
        ]);

        return back()->with('success', "Bank account ({$account->bank_name} — {$account->currency}) added.");
    }

    public function updateBankAccount(Request $request, CompanyBankAccount $bankAccount): RedirectResponse
    {
        $validated = $this->validateBankAccount($request);

        DB::transaction(function () use ($bankAccount, $validated): void {
            if ($validated['is_default']) {
                CompanyBankAccount::query()
                    ->where('currency', $validated['currency'])
                    ->where('id', '!=', $bankAccount->id)
                    ->update(['is_default' => false]);
            }

            $bankAccount->update($validated);
        });

        AuditLogger::log('bank_account.updated', $bankAccount, [
            'bank_name' => $bankAccount->bank_name,
            'currency' => $bankAccount->currency,
        ]);

        return back()->with('success', "Bank account ({$bankAccount->bank_name} — {$bankAccount->currency}) updated.");
    }

    public function destroyBankAccount(CompanyBankAccount $bankAccount): RedirectResponse
    {
        $label = "{$bankAccount->bank_name} ({$bankAccount->currency})";
        $bankAccount->delete();

        AuditLogger::log('bank_account.deleted', $bankAccount, ['bank_name' => $bankAccount->bank_name]);

        return back()->with('success', "Bank account {$label} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBankAccount(Request $request): array
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'bank_name' => ['required', 'string', 'max:150'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'string', 'max:80'],
            'account_type' => ['nullable', 'string', 'max:60'],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'routing_number' => ['nullable', 'string', 'max:80'],
            'wire_routing_number' => ['nullable', 'string', 'max:80'],
            'sort_code' => ['nullable', 'string', 'max:80'],
            'swift_code' => ['nullable', 'string', 'max:80'],
            'bank_address' => ['nullable', 'string', 'max:300'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        return $validated;
    }
}
