<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        $services = Service::query()
            ->with('category:id,name')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('service_category_id')
            ->orderBy('sort_order')
            ->paginate(15)
            ->withQueryString();

        $categories = ServiceCategory::query()->orderBy('sort_order')->get(['id', 'name']);

        return Inertia::render('admin/services/Index', [
            'services' => $services,
            'categories' => $categories,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateService($request);
        $validated['slug'] = $this->uniqueSlug($validated['name']);

        $service = Service::query()->create($validated);

        AuditLogger::log('service.created', $service, ['name' => $service->name]);

        return back()->with('success', "Service '{$service->name}' created.");
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $validated = $this->validateService($request);
        $service->update($validated);

        AuditLogger::log('service.updated', $service, ['name' => $service->name]);

        return back()->with('success', "Service '{$service->name}' updated.");
    }

    public function destroy(Service $service): RedirectResponse
    {
        $name = $service->name;
        $service->delete();

        AuditLogger::log('service.deleted', $service, ['name' => $name]);

        return back()->with('success', "Service '{$name}' deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateService(Request $request): array
    {
        $data = $request->validate([
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'business_problems' => ['nullable', 'array'],
            'business_problems.*' => ['string', 'max:300'],
            'benefits' => ['nullable', 'array'],
            'benefits.*' => ['string', 'max:300'],
            'scope' => ['nullable', 'array'],
            'scope.*' => ['string', 'max:300'],
            'pricing_method' => ['required', 'string', Rule::in(['fixed', 'hourly', 'daily', 'quotation', 'monthly', 'annual'])],
            'default_price' => ['nullable', 'numeric', 'min:0'],
            'usd_price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'estimated_duration' => ['nullable', 'string', 'max:100'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (Service::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
