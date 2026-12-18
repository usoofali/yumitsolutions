<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InsightController extends Controller
{
    public function index(): Response
    {
        $posts = BlogPost::query()
            ->with('author:id,name')
            ->latest('created_at')
            ->paginate(15);

        return Inertia::render('admin/insights/Index', [
            'posts' => $posts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePost($request);
        $validated['slug'] = $this->uniqueSlug($validated['title']);
        $validated['author_id'] = Auth::id();

        if ($validated['status'] === 'published' && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        $post = BlogPost::query()->create($validated);

        AuditLogger::log('insight.created', $post, ['title' => $post->title]);

        return back()->with('success', "Article '{$post->title}' created.");
    }

    public function update(Request $request, BlogPost $insight): RedirectResponse
    {
        $validated = $this->validatePost($request);

        if ($validated['status'] === 'published' && empty($validated['published_at']) && $insight->published_at === null) {
            $validated['published_at'] = now();
        }

        $insight->update($validated);

        AuditLogger::log('insight.updated', $insight, ['title' => $insight->title]);

        return back()->with('success', "Article '{$insight->title}' updated.");
    }

    public function destroy(BlogPost $insight): RedirectResponse
    {
        $title = $insight->title;
        $insight->delete();

        AuditLogger::log('insight.deleted', $insight, ['title' => $title]);

        return back()->with('success', "Article '{$title}' deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePost(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:220'],
            'category' => ['required', 'string', 'max:100'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'excerpt' => ['nullable', 'string', 'max:600'],
            'content' => ['required', 'string'],
            'is_featured' => ['boolean'],
            'status' => ['required', 'string', Rule::in(['draft', 'published', 'scheduled'])],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:220'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);

        $data['is_featured'] = $request->boolean('is_featured');

        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 1;

        while (BlogPost::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
