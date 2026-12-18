<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\SaasProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SaasProductController extends Controller
{
    public function index(): Response
    {
        $products = SaasProduct::query()
            ->withCount('subscriptions')
            ->orderBy('name')
            ->get();

        return Inertia::render('admin/saas/Products', [
            'products' => $products,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $validated['slug'] = $this->uniqueSlug($validated['name']);

        $product = SaasProduct::query()->create($validated);

        AuditLogger::log('saas_product.created', $product, ['name' => $product->name]);

        return back()->with('success', "SaaS Product '{$product->name}' created.");
    }

    public function update(Request $request, SaasProduct $saasProduct): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $saasProduct->update($validated);

        AuditLogger::log('saas_product.updated', $saasProduct, ['name' => $saasProduct->name]);

        return back()->with('success', "SaaS Product '{$saasProduct->name}' updated.");
    }

    public function destroy(SaasProduct $saasProduct): RedirectResponse
    {
        $name = $saasProduct->name;
        $saasProduct->delete();

        AuditLogger::log('saas_product.deleted', $saasProduct, ['name' => $name]);

        return back()->with('success', "SaaS Product '{$name}' archived.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'target_audience' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            'supported_billing_cycles' => ['nullable', 'array'],
            'supported_billing_cycles.*' => ['string', 'in:annual,termly,quarterly,monthly'],
            'default_setup_fee' => ['nullable', 'numeric', 'min:0'],
            'usd_setup_fee' => ['nullable', 'numeric', 'min:0'],
            'default_annual_fee' => ['nullable', 'numeric', 'min:0'],
            'usd_annual_fee' => ['nullable', 'numeric', 'min:0'],
            'default_termly_fee' => ['nullable', 'numeric', 'min:0'],
            'usd_termly_fee' => ['nullable', 'numeric', 'min:0'],
            'default_quarterly_fee' => ['nullable', 'numeric', 'min:0'],
            'usd_quarterly_fee' => ['nullable', 'numeric', 'min:0'],
            'default_monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'usd_monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'default_hosting_fee' => ['nullable', 'numeric', 'min:0'],
            'usd_hosting_fee' => ['nullable', 'numeric', 'min:0'],
            'default_domain_fee' => ['nullable', 'numeric', 'min:0'],
            'usd_domain_fee' => ['nullable', 'numeric', 'min:0'],
            'default_ssl_fee' => ['nullable', 'numeric', 'min:0'],
            'usd_ssl_fee' => ['nullable', 'numeric', 'min:0'],
            'default_maintenance_fee' => ['nullable', 'numeric', 'min:0'],
            'usd_maintenance_fee' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
            'is_public' => ['boolean'],
        ]);

        foreach ([
            'default_setup_fee', 'default_annual_fee', 'default_termly_fee',
            'default_quarterly_fee', 'default_monthly_fee', 'default_hosting_fee',
            'default_domain_fee', 'default_ssl_fee', 'default_maintenance_fee',
        ] as $field) {
            $data[$field] = $data[$field] ?? 0;
        }

        $data['is_active'] = $request->boolean('is_active', true);
        $data['is_public'] = $request->boolean('is_public', true);
        $data['supported_billing_cycles'] = $data['supported_billing_cycles'] ?? ['annual', 'termly', 'quarterly', 'monthly'];

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (SaasProduct::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
