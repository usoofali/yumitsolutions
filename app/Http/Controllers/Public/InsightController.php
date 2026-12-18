<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InsightController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $category = $request->string('category')->trim()->toString();

        $posts = BlogPost::query()
            ->published()
            ->with('author:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        $categories = BlogPost::query()
            ->published()
            ->distinct()
            ->pluck('category')
            ->values();

        return Inertia::render('public/Insights/Index', [
            'posts' => $posts,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category' => $category,
            ],
        ]);
    }

    public function show(BlogPost $post): Response
    {
        $isPublished = $post->status === 'published'
            || ($post->status === 'scheduled' && $post->published_at !== null && $post->published_at->isPast());

        abort_unless($isPublished, 404);

        $post->load('author:id,name');

        $relatedPosts = BlogPost::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->where('category', $post->category)
            ->latest('published_at')
            ->limit(3)
            ->get(['id', 'title', 'slug', 'category', 'excerpt', 'published_at']);

        return Inertia::render('public/Insights/Show', [
            'post' => $post,
            'relatedPosts' => $relatedPosts,
        ]);
    }
}
