<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, LeadItem } from '@/types';

const props = defineProps<{
    leads: { data: LeadItem[] };
    staff: Array<{ id: number; name: string }>;
    filters: { search: string; status: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Leads & Enquiries', href: '/admin/leads' },
];

const search = ref(props.filters.search);
const statusFilter = ref(props.filters.status);
const selectedLead = ref<LeadItem | null>(null);

const form = useForm({
    status: 'new',
    priority: 'normal',
    assigned_to: '' as number | string,
    follow_up_date: '',
    internal_notes: '',
});

const applyFilters = () => {
    router.get('/admin/leads', {
        ...(search.value ? { search: search.value } : {}),
        ...(statusFilter.value ? { status: statusFilter.value } : {}),
    }, { preserveState: true });
};

const openLead = (lead: LeadItem) => {
    selectedLead.value = lead;
    form.status = lead.status;
    form.priority = lead.priority;
    form.assigned_to = lead.assigned_to ?? '';
    form.follow_up_date = lead.follow_up_date ? lead.follow_up_date.slice(0, 10) : '';
    form.internal_notes = lead.internal_notes ?? '';
};

const saveLead = () => {
    if (!selectedLead.value) return;
    form.patch(`/admin/leads/${selectedLead.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            selectedLead.value = null;
        },
    });
};

const convertToClient = (lead: LeadItem, createProject: boolean) => {
    router.post(`/admin/leads/${lead.id}/convert`, { create_project: createProject });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Leads & Enquiries" />

        <div class="p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Leads &amp; Website Enquiries</h1>
                    <p class="text-sm text-muted-foreground">Track, assign, and follow up on incoming enquiries.</p>
                </div>
                <form class="flex flex-wrap gap-2" @submit.prevent="applyFilters">
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search ref, name, email..."
                        class="rounded-md border bg-background px-3 py-1.5 text-sm"
                    />
                    <select v-model="statusFilter" class="rounded-md border bg-background px-3 py-1.5 text-sm" @change="applyFilters">
                        <option value="">All Statuses</option>
                        <option value="new">New</option>
                        <option value="contacted">Contacted</option>
                        <option value="discussion">Discussion</option>
                        <option value="proposal_sent">Proposal Sent</option>
                        <option value="negotiation">Negotiation</option>
                        <option value="converted">Converted</option>
                        <option value="lost">Lost</option>
                    </select>
                </form>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Ref</th>
                            <th class="px-4 py-3">Contact</th>
                            <th class="px-4 py-3">Type / Service</th>
                            <th class="px-4 py-3">Priority</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Assigned</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="lead in leads.data" :key="lead.id">
                            <td class="px-4 py-3 font-mono text-xs font-semibold">{{ lead.reference_number }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ lead.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ lead.email }}</div>
                                <div v-if="lead.organization" class="text-xs text-muted-foreground">{{ lead.organization }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="capitalize font-medium">{{ lead.enquiry_type }}</div>
                                <div class="text-xs text-muted-foreground">{{ lead.service?.name ?? 'General' }}</div>
                            </td>
                            <td class="px-4 py-3 capitalize">{{ lead.priority }}</td>
                            <td class="px-4 py-3 capitalize">{{ lead.status.replace('_', ' ') }}</td>
                            <td class="px-4 py-3 text-xs">{{ lead.assignee?.name ?? 'Unassigned' }}</td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    type="button"
                                    class="rounded-md border px-3 py-1 text-xs font-medium hover:bg-muted"
                                    @click="openLead(lead)"
                                >
                                    Manage
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!leads.data.length">
                            <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">No leads found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Edit Lead Drawer/Modal -->
            <div v-if="selectedLead" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-lg rounded-xl border bg-background p-6 space-y-4 shadow-xl">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold">{{ selectedLead.reference_number }} — {{ selectedLead.name }}</h2>
                        <button type="button" class="text-sm text-muted-foreground" @click="selectedLead = null">Close</button>
                    </div>
                    <p class="text-sm text-muted-foreground bg-muted/50 rounded-lg p-3 whitespace-pre-line">
                        {{ selectedLead.description }}
                    </p>
                    <form class="space-y-4" @submit.prevent="saveLead">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium mb-1">Status</label>
                                <select v-model="form.status" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="new">New</option>
                                    <option value="contacted">Contacted</option>
                                    <option value="discussion">Discussion</option>
                                    <option value="proposal_sent">Proposal Sent</option>
                                    <option value="negotiation">Negotiation</option>
                                    <option value="converted">Converted</option>
                                    <option value="lost">Lost</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Priority</label>
                                <select v-model="form.priority" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="low">Low</option>
                                    <option value="normal">Normal</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium mb-1">Assign Staff</label>
                                <select v-model="form.assigned_to" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="">Unassigned</option>
                                    <option v-for="s in staff" :key="s.id" :value="s.id">{{ s.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Follow-Up Date</label>
                                <input v-model="form.follow_up_date" type="date" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Internal Notes</label>
                            <textarea v-model="form.internal_notes" rows="3" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t">
                            <div class="flex gap-2">
                                <Link
                                    v-if="selectedLead.converted_client_id"
                                    :href="`/admin/clients/${selectedLead.converted_client_id}`"
                                    class="rounded-md border border-emerald-500/40 bg-emerald-500/10 px-3 py-2 text-xs font-semibold text-emerald-700"
                                >
                                    View Converted Client
                                </Link>
                                <button
                                    v-else
                                    type="button"
                                    class="rounded-md border border-emerald-600 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50"
                                    @click="convertToClient(selectedLead, true)"
                                >
                                    Convert to Client &amp; Project
                                </button>
                            </div>
                            <div class="flex gap-2">
                                <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="selectedLead = null">Cancel</button>
                                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                    Save Changes
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
