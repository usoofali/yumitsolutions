<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\ProjectTask;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $projects = Project::query()
            ->with(['client:id,client_code,name', 'assignee:id,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('project_code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $clients = Client::query()->orderBy('name')->get(['id', 'client_code', 'name']);
        $staff = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return Inertia::render('admin/projects/Index', [
            'projects' => $projects,
            'clients' => $clients,
            'staff' => $staff,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProject($request);
        $validated['project_code'] = Project::generateProjectCode();

        $project = Project::query()->create($validated);

        AuditLogger::log('project.created', $project, [
            'project_code' => $project->project_code,
            'title' => $project->title,
        ]);

        return redirect()->route('admin.projects.show', $project)->with('success', "Project {$project->project_code} created.");
    }

    public function show(Project $project): Response
    {
        $project->load([
            'client:id,client_code,name,email,phone',
            'assignee:id,name',
            'milestones',
            'tasks.assignee:id,name',
            'documents.uploader:id,name',
        ]);

        $staff = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return Inertia::render('admin/projects/Show', [
            'project' => $project,
            'staff' => $staff,
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $validated = $this->validateProject($request);
        $project->update($validated);

        AuditLogger::log('project.updated', $project, [
            'project_code' => $project->project_code,
            'status' => $project->status,
            'progress' => $project->progress_percentage,
        ]);

        return back()->with('success', "Project {$project->project_code} updated.");
    }

    public function destroy(Project $project): RedirectResponse
    {
        $code = $project->project_code;
        $project->delete();

        AuditLogger::log('project.deleted', $project, ['project_code' => $code]);

        return redirect()->route('admin.projects.index')->with('success', "Project {$code} archived.");
    }

    public function storeMilestone(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'due_date' => ['nullable', 'date'],
        ]);

        $project->milestones()->create([
            ...$validated,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Milestone added.');
    }

    public function updateMilestone(Request $request, Project $project, ProjectMilestone $milestone): RedirectResponse
    {
        abort_unless($milestone->project_id === $project->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['pending', 'in_progress', 'completed'])],
        ]);

        $milestone->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'completed' ? now() : null,
        ]);

        return back()->with('success', 'Milestone updated.');
    }

    public function storeTask(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'milestone_id' => ['nullable', 'integer', 'exists:project_milestones,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', 'string', Rule::in(['low', 'normal', 'high', 'urgent'])],
        ]);

        $project->tasks()->create([
            ...$validated,
            'status' => 'todo',
        ]);

        return back()->with('success', 'Task added.');
    }

    public function updateTask(Request $request, Project $project, ProjectTask $task): RedirectResponse
    {
        abort_unless($task->project_id === $project->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['todo', 'in_progress', 'review', 'done'])],
        ]);

        $task->update($validated);

        return back()->with('success', 'Task updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProject(Request $request): array
    {
        return $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'title' => ['required', 'string', 'max:220'],
            'description' => ['nullable', 'string'],
            'scope_of_work' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'expected_completion_date' => ['nullable', 'date'],
            'actual_completion_date' => ['nullable', 'date'],
            'contract_amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['required', 'string', Rule::in([
                'planning', 'awaiting_approval', 'in_progress', 'on_hold',
                'testing', 'awaiting_client_review', 'completed', 'cancelled',
            ])],
            'progress_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
