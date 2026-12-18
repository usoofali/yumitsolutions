<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface ProjectRow {
    id: number;
    project_code: string;
    title: string;
    status: string;
    progress_percentage: number;
    contract_amount: string | null;
    currency: string;
    expected_completion_date: string | null;
    client?: { id: number; client_code: string; name: string } | null;
    assignee?: { id: number; name: string } | null;
}

const props = defineProps<{
    projects: { data: ProjectRow[] };
    clients: Array<{ id: number; client_code: string; name: string }>;
    staff: Array<{ id: number; name: string }>;
    filters: { search: string; status: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Projects', href: '/admin/projects' },
];

const search = ref(props.filters.search);
const statusFilter = ref(props.filters.status);
const showModal = ref(false);

const form = useForm({
    client_id: '' as number | string,
    title: '',
    description: '',
    scope_of_work: '',
    start_date: '',
    expected_completion_date: '',
    contract_amount: '',
    currency: 'NGN',
    assigned_to: '' as number | string,
    status: 'planning',
    progress_percentage: 0,
});

const applyFilters = () => {
    router.get('/admin/projects', {
        ...(search.value ? { search: search.value } : {}),
        ...(statusFilter.value ? { status: statusFilter.value } : {}),
    }, { preserveState: true });
};

const submit = () => {
    form.post('/admin/projects', {
        onSuccess: () => {
            showModal.value = false;
            form.reset();
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Projects" />

        <div class="p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Project Management</h1>
                    <p class="text-sm text-muted-foreground">Track delivery milestones, tasks, and progress.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form class="flex gap-2" @submit.prevent="applyFilters">
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search code or title..."
                            class="rounded-md border bg-background px-3 py-1.5 text-sm"
                        />
                        <select v-model="statusFilter" class="rounded-md border bg-background px-3 py-1.5 text-sm" @change="applyFilters">
                            <option value="">All Statuses</option>
                            <option value="planning">Planning</option>
                            <option value="awaiting_approval">Awaiting Approval</option>
                            <option value="in_progress">In Progress</option>
                            <option value="on_hold">On Hold</option>
                            <option value="testing">Testing</option>
                            <option value="awaiting_client_review">Awaiting Client Review</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </form>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                        @click="showModal = true"
                    >
                        <Plus class="h-4 w-4" />
                        New Project
                    </button>
                </div>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Project ID</th>
                            <th class="px-4 py-3">Title &amp; Client</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Progress</th>
                            <th class="px-4 py-3">Value</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="p in projects.data" :key="p.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold">{{ p.project_code }}</td>
                            <td class="px-4 py-3">
                                <Link :href="`/admin/projects/${p.id}`" class="font-medium hover:underline">
                                    {{ p.title }}
                                </Link>
                                <div class="text-xs text-muted-foreground">{{ p.client?.name }}</div>
                            </td>
                            <td class="px-4 py-3 capitalize">{{ p.status.replace('_', ' ') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-20 rounded-full bg-muted overflow-hidden">
                                        <div class="h-full bg-emerald-600" :style="{ width: `${p.progress_percentage}%` }" />
                                    </div>
                                    <span class="text-xs">{{ p.progress_percentage }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs font-mono">
                                {{ p.contract_amount ? `${p.currency} ${Number(p.contract_amount).toLocaleString()}` : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Link :href="`/admin/projects/${p.id}`" class="rounded-md border px-3 py-1 text-xs font-medium hover:bg-muted">
                                    Manage
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!projects.data.length">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">No projects created yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-xl rounded-xl border bg-background p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                    <h2 class="text-lg font-bold">Create New Project</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <label class="block text-xs font-medium mb-1">Client *</label>
                            <select v-model="form.client_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="">Select client...</option>
                                <option v-for="c in clients" :key="c.id" :value="c.id">
                                    {{ c.client_code }} — {{ c.name }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Project Title *</label>
                            <input v-model="form.title" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Description</label>
                            <textarea v-model="form.description" rows="3" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Currency</label>
                                <select v-model="form.currency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="NGN">NGN</option>
                                    <option value="USD">USD</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Contract Amount</label>
                                <input v-model="form.contract_amount" type="number" step="0.01" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Lead Staff</label>
                                <select v-model="form.assigned_to" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="">Unassigned</option>
                                    <option v-for="s in staff" :key="s.id" :value="s.id">{{ s.name }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Start Date</label>
                                <input v-model="form.start_date" type="date" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Expected Completion</label>
                                <input v-model="form.expected_completion_date" type="date" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Create Project
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
