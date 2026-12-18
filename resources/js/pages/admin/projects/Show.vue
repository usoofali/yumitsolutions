<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    project: {
        id: number;
        project_code: string;
        client_id: number;
        title: string;
        description: string | null;
        scope_of_work: string | null;
        start_date: string | null;
        expected_completion_date: string | null;
        actual_completion_date: string | null;
        contract_amount: string | null;
        currency: string;
        assigned_to: number | null;
        status: string;
        progress_percentage: number;
        internal_notes: string | null;
        client: { id: number; client_code: string; name: string };
        milestones: Array<{ id: number; title: string; due_date: string | null; status: string }>;
        tasks: Array<{
            id: number;
            title: string;
            priority: string;
            status: string;
            due_date: string | null;
            assignee?: { id: number; name: string } | null;
        }>;
    };
    staff: Array<{ id: number; name: string }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Projects', href: '/admin/projects' },
    { title: props.project.project_code, href: `/admin/projects/${props.project.id}` },
];

const form = useForm({
    client_id: props.project.client_id,
    title: props.project.title,
    description: props.project.description ?? '',
    scope_of_work: props.project.scope_of_work ?? '',
    contract_amount: props.project.contract_amount ?? '',
    currency: props.project.currency,
    assigned_to: props.project.assigned_to ?? '',
    status: props.project.status,
    progress_percentage: props.project.progress_percentage,
    internal_notes: props.project.internal_notes ?? '',
});

const milestoneForm = useForm({ title: '', due_date: '' });
const taskForm = useForm({ title: '', assigned_to: '', priority: 'normal', due_date: '' });

const saveProject = () => {
    form.put(`/admin/projects/${props.project.id}`, { preserveScroll: true });
};

const addMilestone = () => {
    milestoneForm.post(`/admin/projects/${props.project.id}/milestones`, {
        preserveScroll: true,
        onSuccess: () => milestoneForm.reset(),
    });
};

const toggleMilestone = (id: number, status: string) => {
    router.patch(`/admin/projects/${props.project.id}/milestones/${id}`, { status }, { preserveScroll: true });
};

const addTask = () => {
    taskForm.post(`/admin/projects/${props.project.id}/tasks`, {
        preserveScroll: true,
        onSuccess: () => taskForm.reset('title', 'due_date'),
    });
};

const updateTaskStatus = (id: number, status: string) => {
    router.patch(`/admin/projects/${props.project.id}/tasks/${id}`, { status }, { preserveScroll: true });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`${project.project_code} — ${project.title}`" />

        <div class="p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs font-semibold text-emerald-600">{{ project.project_code }}</div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ project.title }}</h1>
                    <Link :href="`/admin/clients/${project.client.id}`" class="text-sm text-muted-foreground hover:underline">
                        Client: {{ project.client.client_code }} — {{ project.client.name }}
                    </Link>
                </div>
            </div>

            <div class="grid lg:grid-cols-12 gap-6">
                <!-- Project Details Form -->
                <form class="lg:col-span-5 rounded-xl border bg-card p-6 space-y-4" @submit.prevent="saveProject">
                    <h2 class="font-semibold">Project Status &amp; Details</h2>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Status</label>
                            <select v-model="form.status" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="planning">Planning</option>
                                <option value="awaiting_approval">Awaiting Approval</option>
                                <option value="in_progress">In Progress</option>
                                <option value="on_hold">On Hold</option>
                                <option value="testing">Testing</option>
                                <option value="awaiting_client_review">Awaiting Client Review</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Progress (%)</label>
                            <input v-model="form.progress_percentage" type="number" min="0" max="100" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Assigned Staff</label>
                            <select v-model="form.assigned_to" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="">Unassigned</option>
                                <option v-for="s in staff" :key="s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Contract ({{ form.currency }})</label>
                            <input v-model="form.contract_amount" type="number" step="0.01" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Scope of Work</label>
                        <textarea v-model="form.scope_of_work" rows="3" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                        Save Project
                    </button>
                </form>

                <!-- Milestones & Tasks -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="rounded-xl border bg-card p-6 space-y-4">
                        <h2 class="font-semibold">Milestones</h2>
                        <form class="flex gap-2" @submit.prevent="addMilestone">
                            <input v-model="milestoneForm.title" type="text" required placeholder="New milestone..." class="flex-1 rounded-md border bg-background px-3 py-1.5 text-sm" />
                            <input v-model="milestoneForm.due_date" type="date" class="rounded-md border bg-background px-3 py-1.5 text-sm" />
                            <button type="submit" class="rounded-md bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground">Add</button>
                        </form>
                        <div class="divide-y text-sm">
                            <div v-for="m in project.milestones" :key="m.id" class="py-2.5 flex items-center justify-between">
                                <div>
                                    <div class="font-medium">{{ m.title }}</div>
                                    <div v-if="m.due_date" class="text-xs text-muted-foreground">Due {{ m.due_date.slice(0, 10) }}</div>
                                </div>
                                <select
                                    :value="m.status"
                                    class="rounded border bg-background px-2 py-1 text-xs"
                                    @change="(e) => toggleMilestone(m.id, (e.target as HTMLSelectElement).value)"
                                >
                                    <option value="pending">Pending</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card p-6 space-y-4">
                        <h2 class="font-semibold">Tasks</h2>
                        <form class="grid sm:grid-cols-4 gap-2" @submit.prevent="addTask">
                            <input v-model="taskForm.title" type="text" required placeholder="Task title..." class="sm:col-span-2 rounded-md border bg-background px-3 py-1.5 text-sm" />
                            <select v-model="taskForm.priority" class="rounded-md border bg-background px-2 py-1.5 text-sm">
                                <option value="low">Low</option>
                                <option value="normal">Normal</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                            <button type="submit" class="rounded-md bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground">Add Task</button>
                        </form>
                        <div class="divide-y text-sm">
                            <div v-for="t in project.tasks" :key="t.id" class="py-2.5 flex items-center justify-between">
                                <div>
                                    <div class="font-medium">{{ t.title }}</div>
                                    <div class="text-xs text-muted-foreground capitalize">{{ t.priority }} priority</div>
                                </div>
                                <select
                                    :value="t.status"
                                    class="rounded border bg-background px-2 py-1 text-xs"
                                    @change="(e) => updateTaskStatus(t.id, (e.target as HTMLSelectElement).value)"
                                >
                                    <option value="todo">To Do</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="review">Review</option>
                                    <option value="done">Done</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
