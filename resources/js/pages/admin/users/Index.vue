<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface RoleOption {
    id: number;
    name: string;
    slug: string;
    description: string | null;
}

interface StaffUser {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    job_title: string | null;
    is_active: boolean;
    roles: RoleOption[];
}

defineProps<{
    users: { data: StaffUser[] };
    roles: RoleOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Users & Roles', href: '/admin/users' },
];

const showModal = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    job_title: '',
    password: '',
    role_ids: [] as number[],
    is_active: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.is_active = true;
    showModal.value = true;
};

const openEdit = (user: StaffUser) => {
    editingId.value = user.id;
    form.name = user.name;
    form.email = user.email;
    form.phone = user.phone ?? '';
    form.job_title = user.job_title ?? '';
    form.password = '';
    form.role_ids = user.roles.map((r) => r.id);
    form.is_active = user.is_active;
    showModal.value = true;
};

const submit = () => {
    if (editingId.value) {
        form.put(`/admin/users/${editingId.value}`, {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post('/admin/users', {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    }
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Users & Roles" />

        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Users &amp; Role-Based Access</h1>
                    <p class="text-sm text-muted-foreground">Manage staff accounts and operational roles.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" />
                    Add Staff User
                </button>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Roles</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="u in users.data" :key="u.id">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ u.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ u.job_title || 'Staff' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ u.email }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="r in u.roles"
                                        :key="r.id"
                                        class="rounded bg-muted px-2 py-0.5 text-xs font-medium"
                                    >
                                        {{ r.name }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="u.is_active ? 'bg-emerald-500/10 text-emerald-700' : 'bg-rose-500/10 text-rose-700'"
                                >
                                    {{ u.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" class="text-xs font-medium hover:underline" @click="openEdit(u)">Edit</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-lg rounded-xl border bg-background p-6 space-y-4 shadow-xl">
                    <h2 class="text-lg font-bold">{{ editingId ? 'Edit Staff User' : 'Add Staff User' }}</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Full Name *</label>
                                <input v-model="form.name" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Email *</label>
                                <input v-model="form.email" type="email" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Job Title</label>
                                <input v-model="form.job_title" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div v-if="!editingId">
                                <label class="block text-xs font-medium mb-1">Initial Password *</label>
                                <input v-model="form.password" type="password" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-2">Assign Roles *</label>
                            <div class="space-y-2">
                                <label v-for="r in roles" :key="r.id" class="flex items-start gap-2 text-sm">
                                    <input v-model="form.role_ids" type="checkbox" :value="r.id" class="mt-0.5" />
                                    <span>
                                        <strong>{{ r.name }}</strong>
                                        <span v-if="r.description" class="block text-xs text-muted-foreground">{{ r.description }}</span>
                                    </span>
                                </label>
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input v-model="form.is_active" type="checkbox" />
                            Account Active
                        </label>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Save User
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
