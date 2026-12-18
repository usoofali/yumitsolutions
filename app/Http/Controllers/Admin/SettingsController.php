<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\Settings\CompanySettingsService;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(CompanySettingsService $settingsService): Response
    {
        return Inertia::render('admin/settings/Index', [
            'settings' => $settingsService->all(),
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
}
