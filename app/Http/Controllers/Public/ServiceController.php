<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MaintenancePackage;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Models\ServiceCategory;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(): Response
    {
        $categories = ServiceCategory::query()
            ->active()
            ->with(['services' => fn ($query) => $query->active()])
            ->get();

        return Inertia::render('public/Services/Index', [
            'categories' => $categories,
        ]);
    }

    public function pricing(): Response
    {
        $categories = ServiceCategory::query()
            ->active()
            ->with(['services' => fn ($query) => $query->active()])
            ->get();

        $maintenancePackages = MaintenancePackage::query()
            ->where('is_active', true)
            ->orderBy('default_monthly_price')
            ->get();

        return Inertia::render('public/Pricing', [
            'categories' => $categories,
            'maintenancePackages' => $maintenancePackages,
        ]);
    }

    public function show(Service $service): Response
    {
        abort_unless($service->is_active, 404);

        $service->load('category');

        $relatedPortfolio = PortfolioProject::query()
            ->published()
            ->latest('completion_date')
            ->limit(2)
            ->get()
            ->map(fn (PortfolioProject $project): array => [
                'id' => $project->id,
                'title' => $project->title,
                'slug' => $project->slug,
                'client_name' => $project->publicClientName(),
                'category' => $project->category,
                'summary' => $project->summary,
            ]);

        return Inertia::render('public/Services/Show', [
            'service' => $service,
            'relatedPortfolio' => $relatedPortfolio,
        ]);
    }
}
