<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface ClientRow {
    id: number;
    client_code: string;
    type: string;
    name: string;
    contact_person: string | null;
    email: string | null;
    phone: string | null;
    whatsapp_number: string | null;
    address: string | null;
    country: string | null;
    state: string | null;
    business_category: string | null;
    tax_id: string | null;
    status: string;
    internal_notes: string | null;
    projects_count: number;
}

const props = defineProps<{
    clients: { data: ClientRow[] };
    filters: { search: string; status: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Clients (CRM)', href: '/admin/clients' },
];

const search = ref(props.filters.search);
const statusFilter = ref(props.filters.status);
const showModal = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    type: 'organization',
    name: '',
    contact_person: '',
    email: '',
    phone: '',
    whatsapp_number: '',
    address: '',
    country: 'Nigeria',
    state: '',
    business_category: '',
    tax_id: '',
    status: 'active',
    internal_notes: '',
    confirm_duplicate: false,
});

const openCreate = () => {
    editingId.value = null;
    form.clearErrors();
    form.reset();
    form.type = 'organization';
    form.country = 'Nigeria';
    form.status = 'active';
    form.confirm_duplicate = false;
    showModal.value = true;
};

const openEdit = (client: ClientRow) => {
    editingId.value = client.id;
    form.clearErrors();
    form.type = client.type || 'organization';
    form.name = client.name;
    form.contact_person = client.contact_person ?? '';
    form.email = client.email ?? '';
    form.phone = client.phone ?? '';
    form.whatsapp_number = client.whatsapp_number ?? '';
    form.address = client.address ?? '';
    form.country = client.country ?? 'Nigeria';
    form.state = client.state ?? '';
    form.business_category = client.business_category ?? '';
    form.tax_id = client.tax_id ?? '';
    form.status = client.status || 'active';
    form.internal_notes = client.internal_notes ?? '';
    form.confirm_duplicate = false;
    showModal.value = true;
};

const applyFilters = () => {
    router.get('/admin/clients', {
        ...(search.value ? { search: search.value } : {}),
        ...(statusFilter.value ? { status: statusFilter.value } : {}),
    }, { preserveState: true });
};

const submit = () => {
    if (editingId.value) {
        form.put(`/admin/clients/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                showModal.value = false;
                editingId.value = null;
            },
        });
    } else {
        form.post('/admin/clients', {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
};

const deleteTarget = ref<ClientRow | null>(null);
const deleting = ref(false);

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/admin/clients/${deleteTarget.value.id}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Clients (CRM)" />

        <div class="p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Clients (CRM)</h1>
                    <p class="text-sm text-muted-foreground">Centralized database of organizations and individual clients.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form class="flex gap-2" @submit.prevent="applyFilters">
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search ID, name, email, phone..."
                            class="rounded-md border bg-background px-3 py-1.5 text-sm"
                        />
                        <select v-model="statusFilter" class="rounded-md border bg-background px-3 py-1.5 text-sm" @change="applyFilters">
                            <option value="">All Statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </form>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                        @click="openCreate"
                    >
                        <Plus class="h-4 w-4" />
                        Register Client
                    </button>
                </div>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Client ID</th>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Contact</th>
                            <th class="px-4 py-3">Projects</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="client in clients.data" :key="client.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold">{{ client.client_code }}</td>
                            <td class="px-4 py-3">
                                <Link :href="`/admin/clients/${client.id}`" class="font-medium hover:underline">
                                    {{ client.name }}
                                </Link>
                                <div v-if="client.contact_person" class="text-xs text-muted-foreground">
                                    Attn: {{ client.contact_person }}
                                </div>
                            </td>
                            <td class="px-4 py-3 capitalize">{{ client.type }}</td>
                            <td class="px-4 py-3 text-xs">
                                <div>{{ client.email || '—' }}</div>
                                <div class="text-muted-foreground">{{ client.phone || '' }}</div>
                            </td>
                            <td class="px-4 py-3">{{ client.projects_count }}</td>
                            <td class="px-4 py-3 capitalize">{{ client.status }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link
                                        :href="`/admin/clients/${client.id}`"
                                        class="rounded-md border px-2.5 py-1 text-xs font-medium hover:bg-muted"
                                    >
                                        Open Profile
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border p-1.5 hover:bg-muted"
                                        title="Edit Client"
                                        @click="openEdit(client)"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border border-rose-500/40 p-1.5 text-rose-600 hover:bg-rose-500/10"
                                        title="Archive Client"
                                        @click="deleteTarget = client"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!clients.data.length">
                            <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">No clients registered yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-xl rounded-xl border bg-background p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                    <h2 class="text-lg font-bold">{{ editingId ? 'Edit Client' : 'Register New Client' }}</h2>

                    <div
                        v-if="!editingId && (form.errors as Record<string, string>).duplicate"
                        class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 space-y-2"
                    >
                        <p>{{ (form.errors as Record<string, string>).duplicate }}</p>
                        <label class="inline-flex items-center gap-2 font-semibold">
                            <input v-model="form.confirm_duplicate" type="checkbox" />
                            Confirm creation despite potential duplicate
                        </label>
                    </div>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Client Type</label>
                                <select v-model="form.type" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="organization">Organization</option>
                                    <option value="individual">Individual</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Client / Business Name *</label>
                                <input v-model="form.name" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Contact Person</label>
                                <input v-model="form.contact_person" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Email</label>
                                <input v-model="form.email" type="email" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Phone</label>
                                <input v-model="form.phone" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">WhatsApp</label>
                                <input v-model="form.whatsapp_number" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Business Category</label>
                                <input v-model="form.business_category" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">State / City</label>
                                <input v-model="form.state" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Country *</label>
                                <input v-model="form.country" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Tax ID</label>
                                <input v-model="form.tax_id" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Status</label>
                                <select v-model="form.status" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Physical Address</label>
                            <input v-model="form.address" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Internal Notes</label>
                            <textarea v-model="form.internal_notes" rows="2" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                {{ editingId ? 'Save Changes' : 'Register Client' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <ConfirmDialog
                :open="deleteTarget !== null"
                title="Archive Client"
                :description="`Are you sure you want to archive ${deleteTarget?.client_code ?? ''} (${deleteTarget?.name ?? ''})?`"
                confirm-label="Archive"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTarget = null; }"
                @confirm="confirmDelete"
            />
        </div>
    </AppLayout>
</template>
