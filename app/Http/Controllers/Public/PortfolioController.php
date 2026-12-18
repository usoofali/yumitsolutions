<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PortfolioProject;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioController extends Controller
{
    public function index(Request $request): Response
    {
        $category = $request->string('category')->toString();

        $projects = PortfolioProject::query()
            ->published()
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->latest('completion_date')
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
                'is_featured' => $project->is_featured,
            ]);

        $categories = PortfolioProject::query()
            ->published()
            ->distinct()
            ->pluck('category')
            ->values();

        return Inertia::render('public/Portfolio/Index', [
            'projects' => $projects,
            'categories' => $categories,
            'selectedCategory' => $category,
        ]);
    }

    public function show(PortfolioProject $project): Response
    {
        abort_unless($project->status === 'published', 404);

        return Inertia::render('public/Portfolio/Show', [
            'project' => [
                'id' => $project->id,
                'title' => $project->title,
                'slug' => $project->slug,
                'client_name' => $project->publicClientName(),
                'category' => $project->category,
                'summary' => $project->summary,
                'challenge' => $project->challenge,
                'solution' => $project->solution,
                'technologies' => $project->technologies ?? [],
                'featured_image' => $project->featured_image,
                'gallery' => $project->gallery ?? [],
                'completion_date' => $project->completion_date?->format('F Y'),
                'project_url' => $project->project_url,
            ],
        ]);
    }
}
