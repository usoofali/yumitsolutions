<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function __invoke(): Response
    {
        $logs = ActivityLog::query()
            ->with('user:id,name,email')
            ->latest()
            ->paginate(25);

        return Inertia::render('admin/audit/Index', [
            'logs' => $logs,
        ]);
    }
}
