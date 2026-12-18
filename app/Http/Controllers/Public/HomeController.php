<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\PortfolioProject;
use App\Models\ServiceCategory;
use App\Models\Testimonial;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $categories = ServiceCategory::query()
            ->active()
            ->with(['services' => fn ($query) => $query->active()])
            ->get();

        $featuredPortfolio = PortfolioProject::query()
            ->published()
            ->where('is_featured', true)
            ->latest('completion_date')
            ->limit(3)
            ->get()
            ->map(fn (PortfolioProject $project): array => [
                'id' => $project->id,
                'title' => $project->title,
                'slug' => $project->slug,
                'client_name' => $project->publicClientName(),
                'category' => $project->category,
                'summary' => $project->summary,
                'technologies' => $project->technologies ?? [],
                'featured_image' => $project->featured_image,
                'completion_date' => $project->completion_date?->format('M Y'),
            ]);

        $testimonials = Testimonial::query()
            ->active()
            ->where('is_featured', true)
            ->limit(4)
            ->get(['id', 'client_name', 'company_name', 'role', 'quote', 'rating']);

        $latestInsights = BlogPost::query()
            ->published()
            ->latest('published_at')
            ->limit(3)
            ->get(['id', 'title', 'slug', 'category', 'excerpt', 'published_at']);

        return Inertia::render('public/Home', [
            'categories' => $categories,
            'featuredPortfolio' => $featuredPortfolio,
            'testimonials' => $testimonials,
            'latestInsights' => $latestInsights,
        ]);
    }
}
