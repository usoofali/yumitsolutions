<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Download, FileText, FolderKanban, MessageSquarePlus, Pencil, Trash2 } from '@lucide/vue';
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
    client: {
        id: number;
        client_code: string;
        type: string;
        name: string;
        contact_person: string | null;
        email: string | null;
        phone: string | null;
        whatsapp_number: string | null;
        address: string | null;
        country: string;
        state: string | null;
        business_category: string | null;
        tax_id: string | null;
        registered_at: string | null;
        status: string;
        internal_notes: string | null;
        projects: Array<{
            id: number;
            project_code: string;
            title: string;
            status: string;
            progress_percentage: number;
            contract_amount: string | null;
            currency: string;
        }>;
        quotations: Array<{
            id: number;
            quotation_number: string;
            quotation_date: string;
            currency: string;
            grand_total: string;
            status: string;
        }>;
        invoices: Array<{
            id: number;
            invoice_number: string;
            invoice_date: string;
            currency: string;
            total_payable: string;
            outstanding_balance: string;
            status: string;
        }>;
        payments: Array<{
            id: number;
            payment_reference: string;
            payment_date: string;
            currency: string;
            amount: string;
            payment_method: string;
        }>;
        maintenance_contracts: Array<{
            id: number;
            contract_reference: string;
            managed_application: string;
            contract_type: string;
            renewal_date: string;
            status: string;
        }>;
        saas_subscriptions: Array<{
            id: number;
            subscription_code: string;
            instance_domain: string | null;
            billing_cycle: string;
            next_billing_date: string;
            status: string;
            product?: { id: number; name: string } | null;
        }>;
        support_tickets: Array<{
            id: number;
            ticket_reference: string;
            title: string;
            priority: string;
            status: string;
        }>;
        communications: Array<{
            id: number;
            channel: string;
            subject: string;
            summary: string;
            communicated_at: string;
            user?: { id: number; name: string } | null;
        }>;
        documents: Array<{
            id: number;
            title: string;
            category: string;
            original_name: string;
            created_at: string;
        }>;
    };
    summary: {
        total_projects: number;
        total_business_value: string;
        outstanding_balance: string;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Clients', href: '/admin/clients' },
    { title: props.client.client_code, href: `/admin/clients/${props.client.id}` },
];

const tabs = ['overview', 'projects', 'quotations', 'invoices', 'payments', 'services', 'communication'] as const;
const activeTab = ref<(typeof tabs)[number]>('overview');

const commForm = useForm({
    channel: 'call',
    subject: '',
    summary: '',
});

const docForm = useForm({
    documentable_type: 'client',
    documentable_id: props.client.id,
    category: 'agreement',
    title: '',
    file: null as File | null,
    is_confidential: true,
});

const logCommunication = () => {
    commForm.post(`/admin/clients/${props.client.id}/communications`, {
        preserveScroll: true,
        onSuccess: () => commForm.reset('subject', 'summary'),
    });
};

const uploadDocument = () => {
    docForm.post('/admin/documents', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => docForm.reset('title', 'file'),
    });
};

const showEditModal = ref(false);

const editForm = useForm({
    type: props.client.type,
    name: props.client.name,
    contact_person: props.client.contact_person ?? '',
    email: props.client.email ?? '',
    phone: props.client.phone ?? '',
    whatsapp_number: props.client.whatsapp_number ?? '',
    address: props.client.address ?? '',
    country: props.client.country || 'Nigeria',
    state: props.client.state ?? '',
    business_category: props.client.business_category ?? '',
    tax_id: props.client.tax_id ?? '',
    status: props.client.status,
    internal_notes: props.client.internal_notes ?? '',
});

const openEditModal = () => {
    editForm.clearErrors();
    editForm.type = props.client.type;
    editForm.name = props.client.name;
    editForm.contact_person = props.client.contact_person ?? '';
    editForm.email = props.client.email ?? '';
    editForm.phone = props.client.phone ?? '';
    editForm.whatsapp_number = props.client.whatsapp_number ?? '';
    editForm.address = props.client.address ?? '';
    editForm.country = props.client.country || 'Nigeria';
    editForm.state = props.client.state ?? '';
    editForm.business_category = props.client.business_category ?? '';
    editForm.tax_id = props.client.tax_id ?? '';
    editForm.status = props.client.status;
    editForm.internal_notes = props.client.internal_notes ?? '';
    showEditModal.value = true;
};

const submitEdit = () => {
    editForm.put(`/admin/clients/${props.client.id}`, {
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
    router.delete(`/admin/clients/${props.client.id}`, {
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`${client.client_code} — ${client.name}`" />

        <div class="p-6 space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs font-semibold text-orange-600">{{ client.client_code }}</div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ client.name }}</h1>
                    <p class="text-sm text-muted-foreground capitalize">
                        {{ client.type }} &bull; {{ client.status }}
                        <span v-if="client.business_category">&bull; {{ client.business_category }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <div class="rounded-lg border bg-card px-4 py-2">
                        <div class="text-xs text-muted-foreground">Projects</div>
                        <div class="font-bold">{{ summary.total_projects }}</div>
                    </div>
                    <div class="rounded-lg border bg-card px-4 py-2">
                        <div class="text-xs text-muted-foreground">Contract Value</div>
                        <div class="font-bold">NGN {{ Number(summary.total_business_value).toLocaleString() }}</div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                        @click="openEditModal"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                        Edit Client
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border border-rose-500/40 px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-500/10"
                        @click="showDeleteDialog = true"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        Archive
                    </button>
                </div>
            </div>

            <!-- 7-Tab Navigation -->
            <div class="flex flex-wrap gap-1 border-b pb-2">
                <button
                    v-for="tab in tabs"
                    :key="tab"
                    type="button"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold capitalize transition-colors"
                    :class="activeTab === tab ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-muted'"
                    @click="activeTab = tab"
                >
                    {{ tab }}
                </button>
            </div>

            <!-- Overview Tab -->
            <div v-if="activeTab === 'overview'" class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 rounded-xl border bg-card p-6 space-y-4">
                    <h2 class="font-semibold">Client Information</h2>
                    <dl class="grid sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-muted-foreground">Contact Person</dt>
                            <dd class="font-medium">{{ client.contact_person || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Email</dt>
                            <dd class="font-medium">{{ client.email || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Phone</dt>
                            <dd class="font-medium">{{ client.phone || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">WhatsApp</dt>
                            <dd class="font-medium">{{ client.whatsapp_number || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Location</dt>
                            <dd class="font-medium">{{ [client.state, client.country].filter(Boolean).join(', ') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Tax ID</dt>
                            <dd class="font-medium">{{ client.tax_id || '—' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-muted-foreground">Address</dt>
                            <dd class="font-medium">{{ client.address || '—' }}</dd>
                        </div>
                        <div v-if="client.internal_notes" class="sm:col-span-2">
                            <dt class="text-xs text-muted-foreground">Internal Notes</dt>
                            <dd class="whitespace-pre-line text-muted-foreground">{{ client.internal_notes }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Documents Card -->
                <div class="lg:col-span-5 rounded-xl border bg-card p-6 space-y-4">
                    <h2 class="font-semibold flex items-center gap-2">
                        <FileText class="h-4 w-4 text-orange-600" />
                        Client Documents
                    </h2>
                    <form class="space-y-3 border-b pb-4" @submit.prevent="uploadDocument">
                        <div class="grid grid-cols-2 gap-2">
                            <input v-model="docForm.title" type="text" required placeholder="Document title" class="rounded-md border bg-background px-2.5 py-1.5 text-xs" />
                            <select v-model="docForm.category" class="rounded-md border bg-background px-2.5 py-1.5 text-xs">
                                <option value="agreement">Agreement</option>
                                <option value="proposal">Proposal</option>
                                <option value="requirements">Requirements</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <input
                                type="file"
                                required
                                class="text-xs flex-1"
                                @change="(e) => { docForm.file = (e.target as HTMLInputElement).files?.[0] ?? null; }"
                            />
                            <button type="submit" :disabled="docForm.processing" class="rounded-md bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground">
                                Upload
                            </button>
                        </div>
                    </form>
                    <ul class="space-y-2 text-xs">
                        <li v-for="doc in client.documents" :key="doc.id" class="flex items-center justify-between rounded-md border p-2.5">
                            <div>
                                <div class="font-medium">{{ doc.title }}</div>
                                <div class="text-muted-foreground capitalize">{{ doc.category }} &bull; {{ doc.original_name }}</div>
                            </div>
                            <a :href="`/admin/documents/${doc.id}/download`" class="inline-flex items-center gap-1 text-orange-600 hover:underline">
                                <Download class="h-3.5 w-3.5" />
                                Download
                            </a>
                        </li>
                        <li v-if="!client.documents.length" class="text-muted-foreground">No documents uploaded yet.</li>
                    </ul>
                </div>
            </div>

            <!-- Projects Tab -->
            <div v-if="activeTab === 'projects'" class="rounded-xl border bg-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold flex items-center gap-2">
                        <FolderKanban class="h-4 w-4 text-orange-600" />
                        Client Projects
                    </h2>
                    <Link href="/admin/projects" class="text-xs font-medium text-orange-600 hover:underline">
                        Manage Projects &rarr;
                    </Link>
                </div>
                <div class="divide-y">
                    <div v-for="p in client.projects" :key="p.id" class="py-3 flex items-center justify-between text-sm">
                        <div>
                            <Link :href="`/admin/projects/${p.id}`" class="font-medium hover:underline">
                                {{ p.project_code }} — {{ p.title }}
                            </Link>
                            <div class="text-xs text-muted-foreground capitalize">{{ p.status.replace('_', ' ') }} &bull; {{ p.progress_percentage }}%</div>
                        </div>
                        <div class="font-mono text-xs">
                            {{ p.contract_amount ? `${p.currency} ${Number(p.contract_amount).toLocaleString()}` : '—' }}
                        </div>
                    </div>
                    <div v-if="!client.projects.length" class="py-6 text-center text-sm text-muted-foreground">
                        No projects linked to this client yet.
                    </div>
                </div>
            </div>

            <!-- Quotations Tab -->
            <div v-if="activeTab === 'quotations'" class="rounded-xl border bg-card p-6 space-y-3">
                <h2 class="font-semibold">Client Quotations</h2>
                <div v-for="q in client.quotations" :key="q.id" class="flex items-center justify-between border-b py-2 text-sm">
                    <Link :href="`/admin/quotations/${q.id}`" class="font-mono text-xs font-semibold hover:underline">{{ q.quotation_number }}</Link>
                    <span class="capitalize text-xs">{{ q.status }}</span>
                    <span class="font-mono text-xs">{{ q.currency }} {{ Number(q.grand_total).toLocaleString() }}</span>
                </div>
                <div v-if="!client.quotations.length" class="text-sm text-muted-foreground">No quotations issued yet.</div>
            </div>

            <!-- Invoices Tab -->
            <div v-if="activeTab === 'invoices'" class="rounded-xl border bg-card p-6 space-y-3">
                <h2 class="font-semibold">Client Invoices</h2>
                <div v-for="inv in client.invoices" :key="inv.id" class="flex items-center justify-between border-b py-2 text-sm">
                    <Link :href="`/admin/invoices/${inv.id}`" class="font-mono text-xs font-semibold hover:underline">{{ inv.invoice_number }}</Link>
                    <span class="capitalize text-xs">{{ inv.status.replace('_', ' ') }}</span>
                    <span class="font-mono text-xs">Bal: {{ inv.currency }} {{ Number(inv.outstanding_balance).toLocaleString() }}</span>
                </div>
                <div v-if="!client.invoices.length" class="text-sm text-muted-foreground">No invoices generated yet.</div>
            </div>

            <!-- Payments Tab -->
            <div v-if="activeTab === 'payments'" class="rounded-xl border bg-card p-6 space-y-3">
                <h2 class="font-semibold">Payment History</h2>
                <div v-for="pay in client.payments" :key="pay.id" class="flex items-center justify-between border-b py-2 text-sm">
                    <span class="font-mono text-xs font-semibold">{{ pay.payment_reference }}</span>
                    <span class="capitalize text-xs">{{ pay.payment_method.replace('_', ' ') }}</span>
                    <span class="font-mono text-xs">{{ pay.currency }} {{ Number(pay.amount).toLocaleString() }}</span>
                </div>
                <div v-if="!client.payments.length" class="text-sm text-muted-foreground">No payments recorded yet.</div>
            </div>

            <!-- Maintenance & Support Tab -->
            <div v-if="activeTab === 'services'" class="space-y-6">
                <div class="rounded-xl border bg-card p-6 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold">SaaS Subscriptions</h2>
                        <Link href="/admin/saas-subscriptions" class="text-xs font-medium text-orange-600 hover:underline">
                            Manage Subscriptions &rarr;
                        </Link>
                    </div>
                    <div v-for="sub in client.saas_subscriptions" :key="sub.id" class="flex items-center justify-between border-b py-2 text-sm">
                        <div>
                            <Link :href="`/admin/saas-subscriptions/${sub.id}`" class="font-medium hover:underline">
                                {{ sub.subscription_code }} — {{ sub.product?.name ?? 'SaaS System' }}
                            </Link>
                            <div class="text-xs text-muted-foreground capitalize">
                                {{ sub.billing_cycle }}
                                <span v-if="sub.instance_domain"> &bull; {{ sub.instance_domain }}</span>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="capitalize text-xs block">{{ sub.status.replace('_', ' ') }}</span>
                            <span class="text-[11px] text-muted-foreground">Renews {{ sub.next_billing_date }}</span>
                        </div>
                    </div>
                    <div v-if="!client.saas_subscriptions.length" class="text-sm text-muted-foreground">No SaaS subscriptions yet.</div>
                </div>
                <div class="rounded-xl border bg-card p-6 space-y-3">
                    <h2 class="font-semibold">Maintenance Contracts</h2>
                    <div v-for="m in client.maintenance_contracts" :key="m.id" class="flex items-center justify-between border-b py-2 text-sm">
                        <Link :href="`/admin/maintenance/${m.id}`" class="font-medium hover:underline">
                            {{ m.contract_reference }} — {{ m.managed_application }} ({{ m.contract_type }})
                        </Link>
                        <span class="capitalize text-xs">{{ m.status.replace('_', ' ') }}</span>
                    </div>
                    <div v-if="!client.maintenance_contracts.length" class="text-sm text-muted-foreground">No maintenance contracts yet.</div>
                </div>
                <div class="rounded-xl border bg-card p-6 space-y-3">
                    <h2 class="font-semibold">Support Tickets</h2>
                    <div v-for="t in client.support_tickets" :key="t.id" class="flex items-center justify-between border-b py-2 text-sm">
                        <Link :href="`/admin/tickets/${t.id}`" class="font-medium hover:underline">
                            {{ t.ticket_reference }} — {{ t.title }}
                        </Link>
                        <span class="capitalize text-xs">{{ t.status.replace('_', ' ') }}</span>
                    </div>
                    <div v-if="!client.support_tickets.length" class="text-sm text-muted-foreground">No support tickets logged yet.</div>
                </div>
            </div>

            <!-- Communication Tab -->
            <div v-if="activeTab === 'communication'" class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 rounded-xl border bg-card p-6 space-y-4">
                    <h2 class="font-semibold flex items-center gap-2">
                        <MessageSquarePlus class="h-4 w-4 text-orange-600" />
                        Log Communication
                    </h2>
                    <form class="space-y-3" @submit.prevent="logCommunication">
                        <div>
                            <label class="block text-xs font-medium mb-1">Channel</label>
                            <select v-model="commForm.channel" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="call">Telephone Call</option>
                                <option value="whatsapp">WhatsApp</option>
                                <option value="email">Email</option>
                                <option value="meeting">Physical Meeting</option>
                                <option value="consultation">Consultation</option>
                                <option value="note">Internal Note</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Subject *</label>
                            <input v-model="commForm.subject" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Summary / Decisions *</label>
                            <textarea v-model="commForm.summary" rows="4" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <button type="submit" :disabled="commForm.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                            Save Record
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-7 rounded-xl border bg-card p-6 space-y-4">
                    <h2 class="font-semibold">Communication History</h2>
                    <div class="space-y-3">
                        <div v-for="c in client.communications" :key="c.id" class="rounded-lg border p-4 text-sm space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold">{{ c.subject }}</span>
                                <span class="rounded bg-muted px-2 py-0.5 text-xs capitalize">{{ c.channel }}</span>
                            </div>
                            <p class="text-muted-foreground whitespace-pre-line">{{ c.summary }}</p>
                            <div class="text-xs text-muted-foreground pt-1">
                                {{ c.user?.name ?? 'Staff' }} &bull; {{ new Date(c.communicated_at).toLocaleString() }}
                            </div>
                        </div>
                        <div v-if="!client.communications.length" class="text-sm text-muted-foreground">
                            No communication records logged yet.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Dialog :open="showEditModal" @update:open="(val) => { showEditModal = val; }">
            <DialogContent class="sm:max-w-xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Edit Client — {{ client.client_code }}</DialogTitle>
                    <DialogDescription>Update client profile, contact details, location, status, or internal notes.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4 mt-2" @submit.prevent="submitEdit">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Client Type</label>
                            <select v-model="editForm.type" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="organization">Organization</option>
                                <option value="individual">Individual</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Client / Business Name *</label>
                            <input v-model="editForm.name" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Contact Person</label>
                            <input v-model="editForm.contact_person" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Email</label>
                            <input v-model="editForm.email" type="email" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Phone</label>
                            <input v-model="editForm.phone" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">WhatsApp</label>
                            <input v-model="editForm.whatsapp_number" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Business Category</label>
                            <input v-model="editForm.business_category" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">State / City</label>
                            <input v-model="editForm.state" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Country *</label>
                            <input v-model="editForm.country" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Tax ID</label>
                            <input v-model="editForm.tax_id" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Status</label>
                            <select v-model="editForm.status" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Physical Address</label>
                        <input v-model="editForm.address" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Internal Notes</label>
                        <textarea v-model="editForm.internal_notes" rows="3" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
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
            title="Archive Client"
            :description="`Are you sure you want to archive ${client.client_code} (${client.name})?`"
            confirm-label="Archive"
            :processing="deleting"
            @update:open="(val) => { showDeleteDialog = val; }"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
