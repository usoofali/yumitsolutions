<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    tickets: {
        data: Array<{
            id: number;
            ticket_reference: string;
            title: string;
            channel: string;
            priority: string;
            status: string;
            client?: { id: number; name: string } | null;
            assignee?: { id: number; name: string } | null;
        }>;
    };
    clients: Array<{ id: number; client_code: string; name: string }>;
    contracts: Array<{ id: number; client_id: number; contract_reference: string; managed_application: string }>;
    staff: Array<{ id: number; name: string }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Support Tickets', href: '/admin/tickets' },
];

const showModal = ref(false);

const form = useForm({
    client_id: '' as number | string,
    maintenance_contract_id: '' as number | string,
    title: '',
    description: '',
    channel: 'whatsapp',
    priority: 'normal',
    assigned_to: '' as number | string,
});

const clientContracts = computed(() =>
    props.contracts.filter((c) => String(c.client_id) === String(form.client_id)),
);

const submit = () => {
    form.post('/admin/tickets', {
        onSuccess: () => {
            showModal.value = false;
            form.reset('title', 'description');
        },
    });
};

const deleteTarget = ref<{ id: number; ref: string } | null>(null);
const deleting = ref(false);

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/admin/tickets/${deleteTarget.value.id}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Support Tickets" />

        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Support Tickets</h1>
                    <p class="text-sm text-muted-foreground">Log and resolve client support requests across WhatsApp, phone, email, and portal.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="showModal = true"
                >
                    <Plus class="h-4 w-4" />
                    New Ticket
                </button>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Ref / Channel</th>
                            <th class="px-4 py-3">Issue &amp; Client</th>
                            <th class="px-4 py-3">Priority / Status</th>
                            <th class="px-4 py-3">Assigned</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="t in tickets.data" :key="t.id">
                            <td class="px-4 py-3">
                                <Link :href="`/admin/tickets/${t.id}`" class="font-mono text-xs font-semibold hover:underline">{{ t.ticket_reference }}</Link>
                                <div class="text-xs text-muted-foreground capitalize">{{ t.channel }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ t.title }}</div>
                                <div class="text-xs text-muted-foreground">{{ t.client?.name }}</div>
                            </td>
                            <td class="px-4 py-3 capitalize">
                                <div class="text-xs font-medium">{{ t.priority }}</div>
                                <div class="text-xs text-muted-foreground">{{ t.status.replace('_', ' ') }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ t.assignee?.name ?? 'Unassigned' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link :href="`/admin/tickets/${t.id}`" class="rounded-md border px-3 py-1 text-xs font-medium hover:bg-muted">
                                        Manage
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border border-rose-500/40 p-1.5 text-rose-600 hover:bg-rose-500/10"
                                        title="Delete Ticket"
                                        @click="deleteTarget = { id: t.id, ref: t.ticket_reference }"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!tickets.data.length">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">No support tickets logged yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-lg rounded-xl border bg-background p-6 space-y-4 shadow-xl">
                    <h2 class="text-lg font-bold">Log Support Ticket</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Client *</label>
                                <select v-model="form.client_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="">Select client...</option>
                                    <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.client_code }} — {{ c.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Contract (Optional)</label>
                                <select v-model="form.maintenance_contract_id" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="">None</option>
                                    <option v-for="c in clientContracts" :key="c.id" :value="c.id">{{ c.contract_reference }} — {{ c.managed_application }}</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Issue Title *</label>
                            <input v-model="form.title" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Description *</label>
                            <textarea v-model="form.description" rows="4" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Channel</label>
                                <select v-model="form.channel" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="whatsapp">WhatsApp</option>
                                    <option value="phone">Phone Call</option>
                                    <option value="email">Email</option>
                                    <option value="portal">Portal</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Priority</label>
                                <select v-model="form.priority" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="low">Low</option>
                                    <option value="normal">Normal</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Assign Staff</label>
                                <select v-model="form.assigned_to" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="">Unassigned</option>
                                    <option v-for="s in staff" :key="s.id" :value="s.id">{{ s.name }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Create Ticket
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <ConfirmDialog
                :open="deleteTarget !== null"
                title="Delete Support Ticket"
                :description="`Are you sure you want to delete ${deleteTarget?.ref ?? ''}? This action cannot be undone.`"
                confirm-label="Delete"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTarget = null; }"
                @confirm="confirmDelete"
            />
        </div>
    </AppLayout>
</template>
