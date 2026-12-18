<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $from = $request->date('from');
        $to = $request->date('to');

        $leadQuery = Lead::query()
            ->when($from !== null, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn ($q) => $q->whereDate('created_at', '<=', $to));

        $clientQuery = Client::query()
            ->when($from !== null, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn ($q) => $q->whereDate('created_at', '<=', $to));

        $projectQuery = Project::query()
            ->when($from !== null, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn ($q) => $q->whereDate('created_at', '<=', $to));

        $stats = [
            'total_clients' => (clone $clientQuery)->count(),
            'active_clients' => (clone $clientQuery)->where('status', 'active')->count(),
            'new_enquiries' => (clone $leadQuery)->where('status', 'new')->count(),
            'active_projects' => (clone $projectQuery)->whereIn('status', ['planning', 'awaiting_approval', 'in_progress', 'testing', 'awaiting_client_review'])->count(),
            'completed_projects' => (clone $projectQuery)->where('status', 'completed')->count(),
            'active_services' => Service::query()->where('is_active', true)->count(),
        ];

        $projectStatusDistribution = Project::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $months = collect(range(5, 0))->map(fn (int $offset) => now()->subMonths($offset)->startOfMonth());
        $acquisitionTrend = [
            'labels' => $months->map(fn ($m) => $m->format('M Y'))->values()->all(),
            'leads' => $months->map(
                fn ($m) => Lead::query()->whereBetween('created_at', [$m, $m->copy()->endOfMonth()])->count(),
            )->values()->all(),
            'clients' => $months->map(
                fn ($m) => Client::query()->whereBetween('created_at', [$m, $m->copy()->endOfMonth()])->count(),
            )->values()->all(),
        ];

        $recentLeads = Lead::query()
            ->with('service:id,name')
            ->latest()
            ->limit(6)
            ->get();

        $upcomingFollowUps = Lead::query()
            ->whereNotNull('follow_up_date')
            ->whereNotIn('status', ['converted', 'lost'])
            ->orderBy('follow_up_date')
            ->limit(5)
            ->get(['id', 'reference_number', 'name', 'organization', 'follow_up_date', 'status']);

        return Inertia::render('admin/Dashboard', [
            'stats' => $stats,
            'projectStatusDistribution' => $projectStatusDistribution,
            'acquisitionTrend' => $acquisitionTrend,
            'recentLeads' => $recentLeads,
            'upcomingFollowUps' => $upcomingFollowUps,
            'filters' => [
                'from' => $from?->toDateString() ?? '',
                'to' => $to?->toDateString() ?? '',
            ],
        ]);
    }
}
