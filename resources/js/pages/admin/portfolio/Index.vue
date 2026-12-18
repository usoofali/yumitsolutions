<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, PortfolioItem } from '@/types';

defineProps<{
    projects: { data: PortfolioItem[] };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Portfolio', href: '/admin/portfolio' },
];

const showModal = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    title: '',
    client_name: '',
    is_client_confidential: false,
    category: 'Software Engineering',
    summary: '',
    challenge: '',
    solution: '',
    completion_date: '',
    project_url: '',
    is_featured: false,
    status: 'draft',
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.category = 'Software Engineering';
    form.status = 'draft';
    showModal.value = true;
};

const openEdit = (item: PortfolioItem) => {
    editingId.value = item.id;
    form.title = item.title;
    form.client_name = item.client_name ?? '';
    form.is_client_confidential = Boolean(item.is_client_confidential);
    form.category = item.category;
    form.summary = item.summary ?? '';
    form.challenge = item.challenge ?? '';
    form.solution = item.solution ?? '';
    form.completion_date = item.completion_date ? String(item.completion_date).slice(0, 10) : '';
    form.project_url = item.project_url ?? '';
    form.is_featured = Boolean(item.is_featured);
    form.status = item.status ?? 'draft';
    showModal.value = true;
};

const submit = () => {
    if (editingId.value) {
        form.put(`/admin/portfolio/${editingId.value}`, {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post('/admin/portfolio', {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    }
};

const deleteTargetId = ref<number | null>(null);
const deleting = ref(false);

const promptDeleteProject = (id: number) => {
    deleteTargetId.value = id;
};

const confirmDeleteProject = () => {
    if (deleteTargetId.value === null) {
        return;
    }
    deleting.value = true;
    router.delete(`/admin/portfolio/${deleteTargetId.value}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTargetId.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Portfolio Management" />

        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Portfolio Projects</h1>
                    <p class="text-sm text-muted-foreground">Publish and manage public case studies.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" />
                    Add Project
                </button>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Title</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="p in projects.data" :key="p.id">
                            <td class="px-4 py-3 font-medium">{{ p.title }}</td>
                            <td class="px-4 py-3 text-xs">
                                {{ p.is_client_confidential ? 'Confidential' : (p.client_name || '—') }}
                            </td>
                            <td class="px-4 py-3 text-xs">{{ p.category }}</td>
                            <td class="px-4 py-3 capitalize">{{ p.status }}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" class="text-xs font-medium hover:underline" @click="openEdit(p)">Edit</button>
                                <button type="button" class="text-xs font-medium text-rose-600 hover:underline" @click="promptDeleteProject(p.id)">Delete</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-xl rounded-xl border bg-background p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                    <h2 class="text-lg font-bold">{{ editingId ? 'Edit Portfolio Project' : 'Add Portfolio Project' }}</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <label class="block text-xs font-medium mb-1">Project Title *</label>
                            <input v-model="form.title" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Client Name</label>
                                <input v-model="form.client_name" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Category *</label>
                                <input v-model="form.category" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Summary</label>
                            <textarea v-model="form.summary" rows="2" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Challenge</label>
                                <textarea v-model="form.challenge" rows="3" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Solution</label>
                                <textarea v-model="form.solution" rows="3" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Status</label>
                                <select v-model="form.status" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="draft">Draft</option>
                                    <option value="published">Published</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Completion Date</label>
                                <input v-model="form.completion_date" type="date" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="flex items-center gap-6 text-sm">
                            <label class="inline-flex items-center gap-2">
                                <input v-model="form.is_client_confidential" type="checkbox" />
                                Client Confidential
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input v-model="form.is_featured" type="checkbox" />
                                Featured
                            </label>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Save Project
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <ConfirmDialog
                :open="deleteTargetId !== null"
                title="Delete Portfolio Project"
                description="Are you sure you want to delete this portfolio project? This action cannot be undone."
                confirm-label="Delete"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTargetId = null; }"
                @confirm="confirmDeleteProject"
            />
        </div>
    </AppLayout>
</template>
