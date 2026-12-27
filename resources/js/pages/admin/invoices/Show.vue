<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BellRing, Copy, Download, Landmark, Mail, MessageCircle, Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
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
    invoice: {
        id: number;
        client_id: number;
        project_id: number | null;
        company_bank_account_id: number | null;
        invoice_number: string;
        invoice_date: string;
        due_date: string | null;
        description: string | null;
        currency: string;
        subtotal: string;
        discount_amount: string;
        tax_rate: string;
        tax_amount: string;
        total_payable: string;
        amount_paid: string;
        outstanding_balance: string;
        status: string;
        payment_instructions: string | null;
        terms_and_conditions: string | null;
        client: { id: number; client_code: string; name: string; email: string | null; whatsapp_number: string | null; phone: string | null };
        quotation?: { id: number; quotation_number: string } | null;
        bank_account?: {
            id: number;
            label: string | null;
            bank_name: string;
            account_name: string;
            account_number: string;
            account_type: string | null;
            currency: string;
            routing_number: string | null;
            wire_routing_number: string | null;
            sort_code: string | null;
            swift_code: string | null;
            bank_address: string | null;
            instructions: string | null;
        } | null;
        items: Array<{
            id: number;
            service_id: number | null;
            description: string;
            quantity: string;
            unit_price: string;
            line_total: string;
        }>;
        payment_allocations: Array<{
            id: number;
            allocated_amount: string;
            payment: { id: number; payment_reference: string; payment_date: string; payment_method: string };
        }>;
        credit_notes: Array<{ id: number; credit_note_number: string; amount: string; reason: string; issued_at: string }>;
    };
    clients: Array<{ id: number; client_code: string; name: string }>;
    projects: Array<{ id: number; client_id: number; project_code: string; title: string }>;
    services: Array<{ id: number; name: string; default_price: string | null; currency: string }>;
    bankAccounts: Array<{
        id: number;
        label: string | null;
        bank_name: string;
        account_name: string;
        account_number: string;
        currency: string;
        is_default: boolean;
    }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Invoices', href: '/admin/invoices' },
    { title: props.invoice.invoice_number, href: `/admin/invoices/${props.invoice.id}` },
];

const showCancelModal = ref(false);
const cancelForm = useForm({ reason: '', amount: '' });

const issueInvoice = () => {
    router.post(`/admin/invoices/${props.invoice.id}/issue`);
};

const sendEmail = () => {
    router.post(`/admin/invoices/${props.invoice.id}/send-email`);
};

const sendReminder = () => {
    router.post(`/admin/invoices/${props.invoice.id}/send-reminder`);
};

const formattedBankText = computed(() => {
    const acc = props.invoice.bank_account;
    if (!acc) return '';
    const lines = [
        `Bank Payment Details (${acc.currency}):`,
        `Bank: ${acc.bank_name}`,
        `Account Name: ${acc.account_name}`,
        `Account Number: ${acc.account_number}`,
    ];
    if (acc.account_type) lines.push(`Account Type: ${acc.account_type}`);
    if (acc.routing_number) lines.push(`ACH Routing: ${acc.routing_number}`);
    if (acc.wire_routing_number) lines.push(`Wire Routing: ${acc.wire_routing_number}`);
    if (acc.sort_code) lines.push(`Sort Code: ${acc.sort_code}`);
    if (acc.swift_code) lines.push(`SWIFT / BIC: ${acc.swift_code}`);
    if (acc.bank_address) lines.push(`Bank Address: ${acc.bank_address}`);
    if (acc.instructions) lines.push(`Note: ${acc.instructions}`);
    return lines.join('\n');
});

const copyBankDetails = async () => {
    if (!formattedBankText.value) return;
    try {
        await navigator.clipboard.writeText(formattedBankText.value);
        toast.success('Bank payment details copied to clipboard.', { duration: 3500 });
    } catch {
        toast.error('Unable to copy bank details.', { duration: 3500 });
    }
};

const whatsappReminderUrl = computed(() => {
    const raw = props.invoice.client.whatsapp_number || props.invoice.client.phone || '';
    const digits = raw.replace(/\D+/g, '');
    if (!digits) return null;
    const bankSuffix = formattedBankText.value ? `\n\n${formattedBankText.value}` : '';
    const text = encodeURIComponent(
        `Hello ${props.invoice.client.name}, this is a reminder regarding Invoice ${props.invoice.invoice_number} with outstanding balance ${props.invoice.currency} ${Number(props.invoice.outstanding_balance).toLocaleString()}.${bankSuffix}`,
    );
    return `https://wa.me/${digits}?text=${text}`;
});

const submitCreditNote = () => {
    cancelForm.post(`/admin/invoices/${props.invoice.id}/cancel`, {
        onSuccess: () => {
            showCancelModal.value = false;
            cancelForm.reset();
        },
    });
};

const showEditModal = ref(false);

const editForm = useForm({
    client_id: props.invoice.client_id,
    project_id: (props.invoice.project_id ?? '') as number | string,
    company_bank_account_id: (props.invoice.company_bank_account_id ?? '') as number | string,
    invoice_date: props.invoice.invoice_date.slice(0, 10),
    due_date: props.invoice.due_date ? props.invoice.due_date.slice(0, 10) : '',
    description: props.invoice.description ?? '',
    currency: props.invoice.currency,
    discount_amount: props.invoice.discount_amount,
    tax_rate: props.invoice.tax_rate,
    payment_instructions: props.invoice.payment_instructions ?? '',
    terms_and_conditions: props.invoice.terms_and_conditions ?? '',
    items: props.invoice.items.map((i) => ({
        service_id: (i.service_id ?? '') as number | string,
        description: i.description,
        quantity: Number(i.quantity),
        unit_price: i.unit_price,
    })),
});

const openEditModal = () => {
    editForm.clearErrors();
    editForm.client_id = props.invoice.client_id;
    editForm.project_id = props.invoice.project_id ?? '';
    editForm.company_bank_account_id = props.invoice.company_bank_account_id ?? '';
    editForm.invoice_date = props.invoice.invoice_date.slice(0, 10);
    editForm.due_date = props.invoice.due_date ? props.invoice.due_date.slice(0, 10) : '';
    editForm.description = props.invoice.description ?? '';
    editForm.currency = props.invoice.currency;
    editForm.discount_amount = props.invoice.discount_amount;
    editForm.tax_rate = props.invoice.tax_rate;
    editForm.payment_instructions = props.invoice.payment_instructions ?? '';
    editForm.terms_and_conditions = props.invoice.terms_and_conditions ?? '';
    editForm.items = props.invoice.items.map((i) => ({
        service_id: i.service_id ?? '',
        description: i.description,
        quantity: Number(i.quantity),
        unit_price: i.unit_price,
    }));
    showEditModal.value = true;
};

const clientProjects = computed(() =>
    props.projects.filter((p) => String(p.client_id) === String(editForm.client_id)),
);

const addItem = () => {
    editForm.items.push({ service_id: '', description: '', quantity: 1, unit_price: '0' });
};

const removeItem = (idx: number) => {
    if (editForm.items.length > 1) {
        editForm.items.splice(idx, 1);
    }
};

const selectService = (idx: number, serviceId: string) => {
    const svc = props.services.find((s) => String(s.id) === serviceId);
    if (svc) {
        editForm.items[idx].description = svc.name;
        if (svc.default_price) {
            editForm.items[idx].unit_price = svc.default_price;
        }
    }
};

const submitEdit = () => {
    editForm.put(`/admin/invoices/${props.invoice.id}`, {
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
    router.delete(`/admin/invoices/${props.invoice.id}`, {
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="invoice.invoice_number" />

        <div class="p-6 max-w-5xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs font-semibold text-orange-600 uppercase">{{ invoice.status.replace('_', ' ') }}</div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ invoice.invoice_number }}</h1>
                    <Link :href="`/admin/clients/${invoice.client.id}`" class="text-sm text-muted-foreground hover:underline">
                        {{ invoice.client.name }}
                    </Link>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="invoice.status !== 'cancelled'"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                        @click="openEditModal"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                        Edit
                    </button>
                    <a
                        :href="`/admin/invoices/${invoice.id}/pdf`"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                    >
                        <Download class="h-3.5 w-3.5" />
                        Download PDF
                    </a>
                    <button
                        v-if="invoice.status !== 'cancelled'"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                        @click="sendEmail"
                    >
                        <Mail class="h-3.5 w-3.5" />
                        Email Client
                    </button>
                    <button
                        v-if="['issued', 'partially_paid', 'overdue'].includes(invoice.status) && Number(invoice.outstanding_balance) > 0"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border border-amber-500/50 bg-amber-500/10 px-3 py-2 text-xs font-medium text-amber-700 hover:bg-amber-500/20"
                        @click="sendReminder"
                    >
                        <BellRing class="h-3.5 w-3.5" />
                        Send Payment Reminder
                    </button>
                    <a
                        v-if="whatsappReminderUrl && Number(invoice.outstanding_balance) > 0"
                        :href="whatsappReminderUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 rounded-md border border-emerald-500/40 px-3 py-2 text-xs font-medium text-orange-700 hover:bg-emerald-50"
                    >
                        <MessageCircle class="h-3.5 w-3.5" />
                        WhatsApp
                    </a>
                    <button
                        v-if="invoice.status === 'draft'"
                        type="button"
                        class="rounded-md bg-primary px-3 py-2 text-xs font-medium text-primary-foreground"
                        @click="issueInvoice"
                    >
                        Issue Invoice
                    </button>
                    <button
                        v-if="invoice.status !== 'cancelled'"
                        type="button"
                        class="rounded-md border border-rose-500/40 px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50"
                        @click="showCancelModal = true"
                    >
                        Cancel / Credit Note
                    </button>
                    <button
                        v-if="!invoice.payment_allocations.length"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border border-rose-500/40 px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-500/10"
                        @click="showDeleteDialog = true"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        Delete
                    </button>
                </div>
            </div>

            <div class="rounded-xl border bg-card overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3 text-right">Qty</th>
                            <th class="px-4 py-3 text-right">Unit Price</th>
                            <th class="px-4 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="item in invoice.items" :key="item.id">
                            <td class="px-4 py-3">{{ item.description }}</td>
                            <td class="px-4 py-3 text-right font-mono">{{ item.quantity }}</td>
                            <td class="px-4 py-3 text-right font-mono">{{ invoice.currency }} {{ Number(item.unit_price).toLocaleString() }}</td>
                            <td class="px-4 py-3 text-right font-mono">{{ invoice.currency }} {{ Number(item.line_total).toLocaleString() }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="border-t bg-muted/20 p-4 flex justify-end">
                    <dl class="w-64 space-y-1.5 text-sm">
                        <div class="flex justify-between"><dt>Total Payable</dt><dd class="font-mono font-semibold">{{ invoice.currency }} {{ Number(invoice.total_payable).toLocaleString() }}</dd></div>
                        <div class="flex justify-between text-orange-700"><dt>Amount Paid</dt><dd class="font-mono">{{ invoice.currency }} {{ Number(invoice.amount_paid).toLocaleString() }}</dd></div>
                        <div class="flex justify-between font-bold border-t pt-1.5"><dt>Outstanding Balance</dt><dd class="font-mono">{{ invoice.currency }} {{ Number(invoice.outstanding_balance).toLocaleString() }}</dd></div>
                    </dl>
                </div>
            </div>

            <div v-if="invoice.bank_account" class="rounded-xl border bg-card p-5 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold flex items-center gap-2">
                        <Landmark class="h-4 w-4 text-orange-500" />
                        Receiving Bank Account ({{ invoice.bank_account.currency }})
                    </h2>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium hover:bg-muted"
                        @click="copyBankDetails"
                    >
                        <Copy class="h-3.5 w-3.5" />
                        Copy Account Details
                    </button>
                </div>
                <div class="grid sm:grid-cols-3 gap-2 text-xs">
                    <div><span class="text-muted-foreground block">Bank Name</span><strong>{{ invoice.bank_account.bank_name }}</strong></div>
                    <div><span class="text-muted-foreground block">Account Name</span><strong>{{ invoice.bank_account.account_name }}</strong></div>
                    <div><span class="text-muted-foreground block">Account Number</span><strong class="font-mono">{{ invoice.bank_account.account_number }}</strong></div>
                    <div v-if="invoice.bank_account.account_type"><span class="text-muted-foreground block">Account Type</span><strong>{{ invoice.bank_account.account_type }}</strong></div>
                    <div v-if="invoice.bank_account.routing_number"><span class="text-muted-foreground block">ACH Routing</span><strong class="font-mono">{{ invoice.bank_account.routing_number }}</strong></div>
                    <div v-if="invoice.bank_account.wire_routing_number"><span class="text-muted-foreground block">Wire Routing</span><strong class="font-mono">{{ invoice.bank_account.wire_routing_number }}</strong></div>
                    <div v-if="invoice.bank_account.swift_code"><span class="text-muted-foreground block">SWIFT / BIC</span><strong class="font-mono">{{ invoice.bank_account.swift_code }}</strong></div>
                    <div v-if="invoice.bank_account.bank_address" class="sm:col-span-2"><span class="text-muted-foreground block">Bank Address</span><strong>{{ invoice.bank_account.bank_address }}</strong></div>
                </div>
            </div>

            <div v-if="invoice.payment_allocations.length" class="rounded-xl border bg-card p-6 space-y-3">
                <h2 class="font-semibold">Payment Allocations</h2>
                <div v-for="alloc in invoice.payment_allocations" :key="alloc.id" class="flex justify-between text-sm border-b pb-2">
                    <span>{{ alloc.payment.payment_reference }} ({{ alloc.payment.payment_date.slice(0, 10) }})</span>
                    <span class="font-mono">{{ invoice.currency }} {{ Number(alloc.allocated_amount).toLocaleString() }}</span>
                </div>
            </div>

            <div v-if="showCancelModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-md rounded-xl border bg-background p-6 space-y-4 shadow-xl">
                    <h2 class="text-lg font-bold">Issue Credit Note / Cancel Invoice</h2>
                    <form class="space-y-4" @submit.prevent="submitCreditNote">
                        <div>
                            <label class="block text-xs font-medium mb-1">Reason *</label>
                            <textarea v-model="cancelForm.reason" rows="3" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Credit Amount (leave blank for full balance)</label>
                            <input v-model="cancelForm.amount" type="number" step="0.01" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showCancelModal = false">Cancel</button>
                            <button type="submit" :disabled="cancelForm.processing" class="rounded-md bg-rose-600 px-4 py-2 text-sm font-medium text-white">
                                Confirm Credit Note
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <Dialog :open="showEditModal" @update:open="(val) => { showEditModal = val; }">
            <DialogContent class="sm:max-w-3xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Edit Invoice — {{ invoice.invoice_number }}</DialogTitle>
                    <DialogDescription>Update dates, description, line items, discount, tax, and terms.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4 mt-2" @submit.prevent="submitEdit">
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Client *</label>
                            <select v-model="editForm.client_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Project (Optional)</label>
                            <select v-model="editForm.project_id" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="">None</option>
                                <option v-for="p in clientProjects" :key="p.id" :value="p.id">{{ p.project_code }} — {{ p.title }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Currency</label>
                            <select v-model="editForm.currency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="NGN">NGN</option>
                                <option value="USD">USD</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Invoice Date *</label>
                            <input v-model="editForm.invoice_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Due Date</label>
                            <input v-model="editForm.due_date" type="date" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Discount</label>
                            <input v-model="editForm.discount_amount" type="number" step="0.01" min="0" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Tax Rate (%)</label>
                            <input v-model="editForm.tax_rate" type="number" step="0.01" min="0" max="100" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Receiving Bank Account</label>
                        <select v-model="editForm.company_bank_account_id" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                            <option value="">None</option>
                            <option v-for="acc in bankAccounts" :key="acc.id" :value="acc.id">
                                [{{ acc.currency }}] {{ acc.label || acc.bank_name }} — {{ acc.account_number }} ({{ acc.account_name }}){{ acc.is_default ? ' ★ Default' : '' }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Description</label>
                        <input v-model="editForm.description" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold uppercase">Line Items</label>
                            <button type="button" class="text-xs font-medium text-orange-600 hover:underline" @click="addItem">+ Add Item</button>
                        </div>
                        <div v-for="(item, idx) in editForm.items" :key="idx" class="grid sm:grid-cols-12 gap-2 items-center">
                            <select
                                v-model="item.service_id"
                                class="sm:col-span-3 rounded-md border bg-background px-2 py-1.5 text-xs"
                                @change="(e) => selectService(idx, (e.target as HTMLSelectElement).value)"
                            >
                                <option value="">Custom item</option>
                                <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                            <input v-model="item.description" type="text" required placeholder="Description" class="sm:col-span-4 rounded-md border bg-background px-2 py-1.5 text-xs" />
                            <input v-model="item.quantity" type="number" step="0.01" min="0.01" required class="sm:col-span-2 rounded-md border bg-background px-2 py-1.5 text-xs" />
                            <input v-model="item.unit_price" type="number" step="0.01" min="0" required class="sm:col-span-2 rounded-md border bg-background px-2 py-1.5 text-xs" />
                            <button type="button" class="sm:col-span-1 text-rose-600 flex justify-center" @click="removeItem(idx)">
                                <Trash2 class="h-4 w-4" />
                            </button>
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
            title="Delete Invoice"
            :description="`Are you sure you want to delete ${invoice.invoice_number}? This action cannot be undone.`"
            confirm-label="Delete"
            :processing="deleting"
            @update:open="(val) => { showDeleteDialog = val; }"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
