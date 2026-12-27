<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BellRing, FilePlus2, Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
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
    contract: {
        id: number;
        client_id: number;
        project_id: number | null;
        maintenance_package_id: number | null;
        contract_reference: string;
        managed_application: string;
        contract_type: string;
        start_date: string;
        end_date: string;
        renewal_date: string;
        amount: string;
        billing_frequency: string;
        currency: string;
        service_level: string | null;
        scope_of_support: string | null;
        status: string;
        notes: string | null;
        client: { id: number; client_code: string; name: string };
        tickets: Array<{
            id: number;
            ticket_reference: string;
            title: string;
            priority: string;
            status: string;
        }>;
    };
    clients: Array<{ id: number; client_code: string; name: string }>;
    projects: Array<{ id: number; client_id: number; project_code: string; title: string }>;
    packages: Array<{
        id: number;
        name: string;
        default_monthly_price: string;
        default_annual_price: string;
        currency: string;
        sla_response_hours: number;
    }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Maintenance Contracts', href: '/admin/maintenance' },
    { title: props.contract.contract_reference, href: `/admin/maintenance/${props.contract.id}` },
];

const generateInvoice = () => {
    router.post(`/admin/maintenance/${props.contract.id}/generate-invoice`);
};

const sendRenewalNotice = () => {
    router.post(`/admin/maintenance/${props.contract.id}/send-renewal-notice`);
};

const showEditModal = ref(false);

const editForm = useForm({
    client_id: props.contract.client_id,
    project_id: (props.contract.project_id ?? '') as number | string,
    maintenance_package_id: (props.contract.maintenance_package_id ?? '') as number | string,
    managed_application: props.contract.managed_application,
    contract_type: props.contract.contract_type,
    start_date: props.contract.start_date.slice(0, 10),
    end_date: props.contract.end_date.slice(0, 10),
    renewal_date: props.contract.renewal_date.slice(0, 10),
    amount: props.contract.amount,
    billing_frequency: props.contract.billing_frequency,
    currency: props.contract.currency,
    scope_of_support: props.contract.scope_of_support ?? '',
    service_level: props.contract.service_level ?? '',
    status: props.contract.status,
    notes: props.contract.notes ?? '',
});

const openEditModal = () => {
    editForm.clearErrors();
    editForm.client_id = props.contract.client_id;
    editForm.project_id = props.contract.project_id ?? '';
    editForm.maintenance_package_id = props.contract.maintenance_package_id ?? '';
    editForm.managed_application = props.contract.managed_application;
    editForm.contract_type = props.contract.contract_type;
    editForm.start_date = props.contract.start_date.slice(0, 10);
    editForm.end_date = props.contract.end_date.slice(0, 10);
    editForm.renewal_date = props.contract.renewal_date.slice(0, 10);
    editForm.amount = props.contract.amount;
    editForm.billing_frequency = props.contract.billing_frequency;
    editForm.currency = props.contract.currency;
    editForm.scope_of_support = props.contract.scope_of_support ?? '';
    editForm.service_level = props.contract.service_level ?? '';
    editForm.status = props.contract.status;
    editForm.notes = props.contract.notes ?? '';
    showEditModal.value = true;
};

const clientProjects = computed(() =>
    props.projects.filter((p) => String(p.client_id) === String(editForm.client_id)),
);

const submitEdit = () => {
    editForm.put(`/admin/maintenance/${props.contract.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
};

const showDeleteDialog = ref(false);
const deleting = ref(false);

const confirmDelete = () => {
    deleting.value = true;
    router.delete(`/admin/maintenance/${props.contract.id}`, {
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="contract.contract_reference" />

        <div class="p-6 max-w-5xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs font-semibold text-orange-600 uppercase">{{ contract.status.replace('_', ' ') }}</div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ contract.contract_reference }} — {{ contract.managed_application }}</h1>
                    <Link :href="`/admin/clients/${contract.client.id}`" class="text-sm text-muted-foreground hover:underline">
                        {{ contract.client.client_code }} — {{ contract.client.name }}
                    </Link>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                        @click="openEditModal"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                        Edit
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-md border border-amber-500/50 bg-amber-500/10 px-4 py-2 text-xs font-medium text-amber-700 hover:bg-amber-500/20"
                        @click="sendRenewalNotice"
                    >
                        <BellRing class="h-4 w-4" />
                        Send Advance Renewal Notice
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-medium text-primary-foreground"
                        @click="generateInvoice"
                    >
                        <FilePlus2 class="h-4 w-4" />
                        Generate Draft Renewal Invoice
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

            <div class="rounded-xl border bg-card p-6 grid sm:grid-cols-3 gap-4 text-sm">
                <div><span class="text-xs text-muted-foreground block">Package</span><strong>{{ contract.contract_type }}</strong></div>
                <div><span class="text-xs text-muted-foreground block">Billing</span><strong>{{ contract.currency }} {{ Number(contract.amount).toLocaleString() }} ({{ contract.billing_frequency }})</strong></div>
                <div><span class="text-xs text-muted-foreground block">Next Renewal</span><strong>{{ contract.renewal_date.slice(0, 10) }}</strong></div>
                <div><span class="text-xs text-muted-foreground block">Start Date</span><span>{{ contract.start_date.slice(0, 10) }}</span></div>
                <div><span class="text-xs text-muted-foreground block">End Date</span><span>{{ contract.end_date.slice(0, 10) }}</span></div>
                <div><span class="text-xs text-muted-foreground block">Service Level</span><span>{{ contract.service_level || 'Standard SLA' }}</span></div>
            </div>

            <div v-if="contract.notes" class="rounded-xl border bg-card p-4 space-y-1">
                <div class="text-xs font-semibold uppercase text-muted-foreground">Notes</div>
                <p class="text-sm whitespace-pre-line">{{ contract.notes }}</p>
            </div>

            <div class="rounded-xl border bg-card p-6 space-y-3">
                <h2 class="font-semibold">Linked Support Tickets</h2>
                <div v-for="t in contract.tickets" :key="t.id" class="flex items-center justify-between border-b py-2 text-sm">
                    <Link :href="`/admin/tickets/${t.id}`" class="font-medium hover:underline">
                        {{ t.ticket_reference }} — {{ t.title }}
                    </Link>
                    <span class="capitalize text-xs">{{ t.status.replace('_', ' ') }}</span>
                </div>
                <div v-if="!contract.tickets.length" class="text-sm text-muted-foreground">No support tickets logged under this contract.</div>
            </div>
        </div>

        <Dialog :open="showEditModal" @update:open="(val) => { showEditModal = val; }">
            <DialogContent class="sm:max-w-xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Edit Maintenance Contract — {{ contract.contract_reference }}</DialogTitle>
                    <DialogDescription>Update dates, billing amount, status, SLA, or notes.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4 mt-2" @submit.prevent="submitEdit">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Client *</label>
                            <select v-model="editForm.client_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.client_code }} — {{ c.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Status</label>
                            <select v-model="editForm.status" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="active">Active</option>
                                <option value="pending_renewal">Pending Renewal</option>
                                <option value="expired">Expired</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Managed Application *</label>
                            <input v-model="editForm.managed_application" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Linked Project</label>
                            <select v-model="editForm.project_id" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="">None</option>
                                <option v-for="p in clientProjects" :key="p.id" :value="p.id">{{ p.title }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Contract Type *</label>
                            <input v-model="editForm.contract_type" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Service Level (SLA)</label>
                            <input v-model="editForm.service_level" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Start Date *</label>
                            <input v-model="editForm.start_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">End Date *</label>
                            <input v-model="editForm.end_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Next Renewal *</label>
                            <input v-model="editForm.renewal_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Billing</label>
                            <select v-model="editForm.billing_frequency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="monthly">Monthly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="annual">Annual</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Currency</label>
                            <select v-model="editForm.currency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="NGN">NGN</option>
                                <option value="USD">USD</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Amount *</label>
                            <input v-model="editForm.amount" type="number" step="0.01" min="0" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Notes</label>
                        <textarea v-model="editForm.notes" rows="2" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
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
            title="Delete Maintenance Contract"
            :description="`Are you sure you want to delete ${contract.contract_reference}? Linked tickets and invoices will remain intact.`"
            confirm-label="Delete"
            :processing="deleting"
            @update:open="(val) => { showDeleteDialog = val; }"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
