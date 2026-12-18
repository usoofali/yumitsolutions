<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BlogPostItem, BreadcrumbItem } from '@/types';

defineProps<{
    posts: { data: BlogPostItem[] };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Insights & Blog', href: '/admin/insights' },
];

const showModal = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    title: '',
    category: 'Software Engineering',
    excerpt: '',
    content: '',
    status: 'draft',
    is_featured: false,
    meta_title: '',
    meta_description: '',
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.category = 'Software Engineering';
    form.status = 'draft';
    showModal.value = true;
};

const openEdit = (post: BlogPostItem) => {
    editingId.value = post.id;
    form.title = post.title;
    form.category = post.category;
    form.excerpt = post.excerpt ?? '';
    form.content = post.content ?? '';
    form.status = post.status ?? 'draft';
    form.is_featured = Boolean(post.is_featured);
    form.meta_title = post.meta_title ?? '';
    form.meta_description = post.meta_description ?? '';
    showModal.value = true;
};

const submit = () => {
    if (editingId.value) {
        form.put(`/admin/insights/${editingId.value}`, {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post('/admin/insights', {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    }
};

const deleteTargetId = ref<number | null>(null);
const deleting = ref(false);

const promptDeletePost = (id: number) => {
    deleteTargetId.value = id;
};

const confirmDeletePost = () => {
    if (deleteTargetId.value === null) {
        return;
    }
    deleting.value = true;
    router.delete(`/admin/insights/${deleteTargetId.value}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTargetId.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Insights & Blog" />

        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Insights &amp; Resources</h1>
                    <p class="text-sm text-muted-foreground">Publish articles, cybersecurity updates, and announcements.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" />
                    New Article
                </button>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Title</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Author</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="post in posts.data" :key="post.id">
                            <td class="px-4 py-3 font-medium">{{ post.title }}</td>
                            <td class="px-4 py-3 text-xs">{{ post.category }}</td>
                            <td class="px-4 py-3 text-xs">{{ post.author?.name ?? '—' }}</td>
                            <td class="px-4 py-3 capitalize">{{ post.status }}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" class="text-xs font-medium hover:underline" @click="openEdit(post)">Edit</button>
                                <button type="button" class="text-xs font-medium text-rose-600 hover:underline" @click="promptDeletePost(post.id)">Delete</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-2xl rounded-xl border bg-background p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                    <h2 class="text-lg font-bold">{{ editingId ? 'Edit Article' : 'New Article' }}</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Title *</label>
                                <input v-model="form.title" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Category *</label>
                                <input v-model="form.category" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Excerpt</label>
                            <textarea v-model="form.excerpt" rows="2" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Content *</label>
                            <textarea v-model="form.content" rows="6" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Status</label>
                                <select v-model="form.status" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="draft">Draft</option>
                                    <option value="published">Published</option>
                                    <option value="scheduled">Scheduled</option>
                                </select>
                            </div>
                            <div class="flex items-end pb-2">
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input v-model="form.is_featured" type="checkbox" />
                                    Featured Article
                                </label>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Save Article
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <ConfirmDialog
                :open="deleteTargetId !== null"
                title="Delete Article"
                description="Are you sure you want to delete this article? This action cannot be undone."
                confirm-label="Delete"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTargetId = null; }"
                @confirm="confirmDeletePost"
            />
        </div>
    </AppLayout>
</template>
