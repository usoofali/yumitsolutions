<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    ticket: {
        id: number;
        ticket_reference: string;
        maintenance_contract_id: number | null;
        title: string;
        description: string;
        channel: string;
        priority: string;
        status: string;
        assigned_to: number | null;
        resolution_details: string | null;
        client: { id: number; client_code: string; name: string };
        activities: Array<{
            id: number;
            activity_type: string;
            notes: string;
            time_spent_minutes: number | null;
            created_at: string;
            user?: { id: number; name: string } | null;
        }>;
    };
    staff: Array<{ id: number; name: string }>;
    contracts: Array<{ id: number; client_id: number; contract_reference: string; managed_application: string }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Support Tickets', href: '/admin/tickets' },
    { title: props.ticket.ticket_reference, href: `/admin/tickets/${props.ticket.id}` },
];

const form = useForm({
    status: props.ticket.status,
    priority: props.ticket.priority,
    assigned_to: props.ticket.assigned_to ?? '',
    resolution_details: props.ticket.resolution_details ?? '',
});

const activityForm = useForm({
    activity_type: 'investigation',
    notes: '',
    time_spent_minutes: '',
});

const updateTicket = () => {
    form.patch(`/admin/tickets/${props.ticket.id}`, { preserveScroll: true });
};

const addActivity = () => {
    activityForm.post(`/admin/tickets/${props.ticket.id}/activities`, {
        preserveScroll: true,
        onSuccess: () => activityForm.reset('notes', 'time_spent_minutes'),
    });
};

const showEditModal = ref(false);

const editForm = useForm({
    title: props.ticket.title,
    description: props.ticket.description,
    channel: props.ticket.channel,
    maintenance_contract_id: (props.ticket.maintenance_contract_id ?? '') as number | string,
    status: props.ticket.status,
    priority: props.ticket.priority,
    assigned_to: (props.ticket.assigned_to ?? '') as number | string,
    resolution_details: props.ticket.resolution_details ?? '',
});

const openEditModal = () => {
    editForm.clearErrors();
    editForm.title = props.ticket.title;
    editForm.description = props.ticket.description;
    editForm.channel = props.ticket.channel;
    editForm.maintenance_contract_id = props.ticket.maintenance_contract_id ?? '';
    editForm.status = props.ticket.status;
    editForm.priority = props.ticket.priority;
    editForm.assigned_to = props.ticket.assigned_to ?? '';
    editForm.resolution_details = props.ticket.resolution_details ?? '';
    showEditModal.value = true;
};

const submitEdit = () => {
    editForm.patch(`/admin/tickets/${props.ticket.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            form.status = editForm.status;
            form.priority = editForm.priority;
            form.assigned_to = editForm.assigned_to;
            form.resolution_details = editForm.resolution_details;
            showEditModal.value = false;
        },
    });
};

const showDeleteDialog = ref(false);
const deleting = ref(false);

const confirmDelete = () => {
    deleting.value = true;
    router.delete(`/admin/tickets/${props.ticket.id}`, {
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="ticket.ticket_reference" />

        <div class="p-6 max-w-5xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs font-semibold text-orange-600 uppercase">{{ ticket.ticket_reference }} &bull; {{ ticket.channel }}</div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ ticket.title }}</h1>
                    <Link :href="`/admin/clients/${ticket.client.id}`" class="text-sm text-muted-foreground hover:underline">
                        {{ ticket.client.client_code }} — {{ ticket.client.name }}
                    </Link>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                        @click="openEditModal"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                        Edit Details
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border border-rose-500/40 px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-500/10"
                        @click="showDeleteDialog = true"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        Delete
                    </button>
                </div>
            </div>

            <div class="grid lg:grid-cols-12 gap-6">
                <form class="lg:col-span-5 rounded-xl border bg-card p-6 space-y-4" @submit.prevent="updateTicket">
                    <h2 class="font-semibold">Ticket Status &amp; Resolution</h2>
                    <p class="text-xs text-muted-foreground bg-muted/50 rounded-md p-3 whitespace-pre-line">{{ ticket.description }}</p>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Status</label>
                            <select v-model="form.status" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="open">Open</option>
                                <option value="assigned">Assigned</option>
                                <option value="in_progress">In Progress</option>
                                <option value="awaiting_client">Awaiting Client</option>
                                <option value="resolved">Resolved</option>
                                <option value="closed">Closed</option>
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
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Assigned Technician</label>
                        <select v-model="form.assigned_to" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                            <option value="">Unassigned</option>
                            <option v-for="s in staff" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Resolution Details</label>
                        <textarea v-model="form.resolution_details" rows="3" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                        Update Ticket
                    </button>
                </form>

                <div class="lg:col-span-7 rounded-xl border bg-card p-6 space-y-4">
                    <h2 class="font-semibold">Support Activity Log</h2>
                    <form class="space-y-3 border-b pb-4" @submit.prevent="addActivity">
                        <div class="grid grid-cols-2 gap-3">
                            <select v-model="activityForm.activity_type" class="rounded-md border bg-background px-3 py-1.5 text-sm">
                                <option value="investigation">Investigation</option>
                                <option value="fix">Fix Applied</option>
                                <option value="update">Client Update</option>
                                <option value="client_reply">Client Reply</option>
                                <option value="note">Internal Note</option>
                            </select>
                            <input v-model="activityForm.time_spent_minutes" type="number" min="1" placeholder="Time spent (mins)" class="rounded-md border bg-background px-3 py-1.5 text-sm" />
                        </div>
                        <textarea v-model="activityForm.notes" rows="2" required placeholder="Record work performed..." class="w-full rounded-md border bg-background px-3 py-1.5 text-sm" />
                        <button type="submit" :disabled="activityForm.processing" class="rounded-md bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground">
                            Log Activity
                        </button>
                    </form>
                    <div class="space-y-3">
                        <div v-for="act in ticket.activities" :key="act.id" class="rounded-lg border p-3 text-sm">
                            <div class="flex justify-between text-xs text-muted-foreground mb-1">
                                <span class="capitalize font-semibold text-foreground">{{ act.activity_type.replace('_', ' ') }}</span>
                                <span>{{ new Date(act.created_at).toLocaleString() }}</span>
                            </div>
                            <p class="whitespace-pre-line">{{ act.notes }}</p>
                        </div>
                        <div v-if="!ticket.activities.length" class="text-sm text-muted-foreground">No support activities recorded yet.</div>
                    </div>
                </div>
            </div>
        </div>

        <Dialog :open="showEditModal" @update:open="(val) => { showEditModal = val; }">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Edit Ticket — {{ ticket.ticket_reference }}</DialogTitle>
                    <DialogDescription>Update the ticket title, description, channel, or linked contract.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4 mt-2" @submit.prevent="submitEdit">
                    <div>
                        <label class="block text-xs font-medium mb-1">Issue Title *</label>
                        <input v-model="editForm.title" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Description *</label>
                        <textarea v-model="editForm.description" rows="4" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Channel</label>
                            <select v-model="editForm.channel" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="whatsapp">WhatsApp</option>
                                <option value="phone">Phone Call</option>
                                <option value="email">Email</option>
                                <option value="portal">Portal</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Linked Contract</label>
                            <select v-model="editForm.maintenance_contract_id" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="">None</option>
                                <option v-for="c in contracts" :key="c.id" :value="c.id">{{ c.contract_reference }} — {{ c.managed_application }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showEditModal = false">Cancel</button>
                        <button type="submit" :disabled="editForm.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                            Save Changes
                        </button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="showDeleteDialog"
            title="Delete Support Ticket"
            :description="`Are you sure you want to delete ${ticket.ticket_reference}? This action cannot be undone.`"
            confirm-label="Delete"
            :processing="deleting"
            @update:open="(val) => { showDeleteDialog = val; }"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
