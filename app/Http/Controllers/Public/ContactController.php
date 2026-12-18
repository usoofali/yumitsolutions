<?php

namespace App\Http\Controllers\Public;

use App\Domain\Settings\CompanySettingsService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreEnquiryRequest;
use App\Models\Lead;
use App\Models\Service;
use App\Notifications\NewLeadReceivedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function index(Request $request): Response
    {
        $services = Service::query()
            ->active()
            ->get(['id', 'name', 'slug']);

        return Inertia::render('public/Contact', [
            'services' => $services,
            'preselectedServiceId' => $request->integer('service') ?: null,
            'preselectedType' => $request->string('type')->toString() ?: 'contact',
        ]);
    }

    public function store(StoreEnquiryRequest $request, CompanySettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validated();

        $lead = Lead::query()->create([
            'reference_number' => Lead::generateReferenceNumber(),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'organization' => $validated['organization'] ?? null,
            'service_id' => $validated['service_id'] ?? null,
            'enquiry_type' => $validated['enquiry_type'],
            'description' => $validated['description'],
            'source' => 'website',
            'priority' => $validated['enquiry_type'] === 'quotation' ? 'high' : 'normal',
            'status' => 'new',
        ]);

        $companyEmail = (string) $settingsService->get('email', '');
        if ($companyEmail !== '') {
            Notification::route('mail', $companyEmail)
                ->notify(new NewLeadReceivedNotification($lead));
        }

        return back()->with(
            'success',
            "Thank you! Your enquiry ({$lead->reference_number}) has been received. Our team will contact you shortly.",
        );
    }
}
