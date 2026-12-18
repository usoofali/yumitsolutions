<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\PortfolioProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioController extends Controller
{
    public function index(): Response
    {
        $projects = PortfolioProject::query()
            ->latest('completion_date')
            ->paginate(15);

        return Inertia::render('admin/portfolio/Index', [
            'projects' => $projects,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProject($request);
        $validated['slug'] = $this->uniqueSlug($validated['title']);

        if ($request->hasFile('featured_image_file')) {
            $validated['featured_image'] = $request->file('featured_image_file')?->store('portfolio', 'public');
        }

        $project = PortfolioProject::query()->create($validated);

        AuditLogger::log('portfolio.created', $project, ['title' => $project->title]);

        return back()->with('success', "Portfolio project '{$project->title}' created.");
    }

    public function update(Request $request, PortfolioProject $portfolio): RedirectResponse
    {
        $validated = $this->validateProject($request);

        if ($request->hasFile('featured_image_file')) {
            $validated['featured_image'] = $request->file('featured_image_file')?->store('portfolio', 'public');
        }

        $portfolio->update($validated);

        AuditLogger::log('portfolio.updated', $portfolio, ['title' => $portfolio->title]);

        return back()->with('success', "Portfolio project '{$portfolio->title}' updated.");
    }

    public function destroy(PortfolioProject $portfolio): RedirectResponse
    {
        $title = $portfolio->title;
        $portfolio->delete();

        AuditLogger::log('portfolio.deleted', $portfolio, ['title' => $title]);

        return back()->with('success', "Portfolio project '{$title}' deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProject(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'client_name' => ['nullable', 'string', 'max:150'],
            'is_client_confidential' => ['boolean'],
            'category' => ['required', 'string', 'max:100'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'challenge' => ['nullable', 'string'],
            'solution' => ['nullable', 'string'],
            'technologies' => ['nullable', 'array'],
            'technologies.*' => ['string', 'max:50'],
            'completion_date' => ['nullable', 'date'],
            'project_url' => ['nullable', 'url', 'max:255'],
            'is_featured' => ['boolean'],
            'status' => ['required', 'string', Rule::in(['draft', 'published'])],
            'featured_image_file' => ['nullable', 'image', 'max:2048'],
        ]);

        unset($data['featured_image_file']);
        $data['is_client_confidential'] = $request->boolean('is_client_confidential');
        $data['is_featured'] = $request->boolean('is_featured');

        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 1;

        while (PortfolioProject::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
