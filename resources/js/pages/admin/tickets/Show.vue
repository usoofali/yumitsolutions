<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    ticket: {
        id: number;
        ticket_reference: string;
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
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="ticket.ticket_reference" />

        <div class="p-6 max-w-5xl space-y-6">
            <div>
                <div class="font-mono text-xs font-semibold text-emerald-600 uppercase">{{ ticket.ticket_reference }} &bull; {{ ticket.channel }}</div>
                <h1 class="text-2xl font-bold tracking-tight">{{ ticket.title }}</h1>
                <Link :href="`/admin/clients/${ticket.client.id}`" class="text-sm text-muted-foreground hover:underline">
                    {{ ticket.client.client_code }} — {{ ticket.client.name }}
                </Link>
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
    </AppLayout>
</template>
