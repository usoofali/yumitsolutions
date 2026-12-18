<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\PortfolioProject;
use App\Models\Service;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = collect([
            route('home'),
            route('about'),
            route('services.index'),
            route('products'),
            route('pricing'),
            route('portfolio.index'),
            route('approach'),
            route('insights.index'),
            route('contact'),
        ]);

        Service::query()->active()->pluck('slug')->each(function (string $slug) use ($urls): void {
            $urls->push(route('services.show', $slug));
        });

        PortfolioProject::query()->published()->pluck('slug')->each(function (string $slug) use ($urls): void {
            $urls->push(route('portfolio.show', $slug));
        });

        BlogPost::query()->published()->pluck('slug')->each(function (string $slug) use ($urls): void {
            $urls->push(route('insights.show', $slug));
        });

        $xml = view('sitemap', ['urls' => $urls])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
