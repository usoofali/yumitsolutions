<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Download, Pencil, Plus, Trash2 } from '@lucide/vue';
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

interface PaymentItem {
    id: number;
    payment_reference: string;
    amount: string;
    unallocated_amount: string;
    currency: string;
    payment_date: string;
    payment_method: string;
    transaction_reference: string | null;
    bank_details: string | null;
    notes: string | null;
    client?: { id: number; client_code: string; name: string } | null;
    allocations?: Array<{ id: number; allocated_amount: string; invoice?: { invoice_number: string } | null }>;
}

const props = defineProps<{
    payments: {
        data: PaymentItem[];
    };
    clients: Array<{ id: number; client_code: string; name: string }>;
    openInvoices: Array<{
        id: number;
        client_id: number;
        invoice_number: string;
        currency: string;
        outstanding_balance: string;
    }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Payments', href: '/admin/payments' },
];

const showModal = ref(false);
const selectedInvoiceId = ref<string>('');

const form = useForm({
    client_id: '' as number | string,
    amount: '',
    currency: 'NGN',
    payment_date: new Date().toISOString().slice(0, 10),
    payment_method: 'bank_transfer',
    transaction_reference: '',
    bank_details: '',
    notes: '',
    allocations: [] as Array<{ invoice_id: number; amount: string }>,
});

const clientInvoices = computed(() =>
    props.openInvoices.filter(
        (inv) => String(inv.client_id) === String(form.client_id) && inv.currency === form.currency,
    ),
);

const submit = () => {
    form.allocations =
        selectedInvoiceId.value !== ''
            ? [{ invoice_id: Number(selectedInvoiceId.value), amount: form.amount }]
            : [];

    form.post('/admin/payments', {
        onSuccess: () => {
            showModal.value = false;
            form.reset('amount', 'transaction_reference', 'bank_details', 'notes');
            selectedInvoiceId.value = '';
        },
    });
};

// Edit Payment Modal
const editingPayment = ref<PaymentItem | null>(null);

const editForm = useForm({
    amount: '',
    payment_date: '',
    payment_method: 'bank_transfer',
    transaction_reference: '',
    bank_details: '',
    notes: '',
});

const openEdit = (p: PaymentItem) => {
    editingPayment.value = p;
    editForm.clearErrors();
    editForm.amount = p.amount;
    editForm.payment_date = p.payment_date.slice(0, 10);
    editForm.payment_method = p.payment_method;
    editForm.transaction_reference = p.transaction_reference ?? '';
    editForm.bank_details = p.bank_details ?? '';
    editForm.notes = p.notes ?? '';
};

const submitEdit = () => {
    if (!editingPayment.value) return;
    editForm.put(`/admin/payments/${editingPayment.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editingPayment.value = null;
        },
    });
};

// Delete Payment Confirmation
const deleteTarget = ref<{ id: number; ref: string } | null>(null);
const deleting = ref(false);

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/admin/payments/${deleteTarget.value.id}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Payments" />

        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Payments &amp; Receipts</h1>
                    <p class="text-sm text-muted-foreground">Record full or partial client payments and allocate to invoices.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="showModal = true"
                >
                    <Plus class="h-4 w-4" />
                    Record Payment
                </button>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Ref / Date</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Amount / Method</th>
                            <th class="px-4 py-3">Allocated To</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="p in payments.data" :key="p.id">
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-semibold">{{ p.payment_reference }}</div>
                                <div class="text-xs text-muted-foreground">{{ p.payment_date.slice(0, 10) }}</div>
                            </td>
                            <td class="px-4 py-3">{{ p.client?.name }}</td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-semibold">{{ p.currency }} {{ Number(p.amount).toLocaleString() }}</div>
                                <div class="text-xs text-muted-foreground capitalize">{{ p.payment_method.replace('_', ' ') }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span v-if="p.allocations?.length">
                                    {{ p.allocations.map((a) => a.invoice?.invoice_number).join(', ') }}
                                </span>
                                <span v-else class="text-muted-foreground">Unallocated Credit</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        :href="`/admin/payments/${p.id}/receipt`"
                                        class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium hover:bg-muted"
                                    >
                                        <Download class="h-3.5 w-3.5" />
                                        PDF
                                    </a>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border p-1.5 hover:bg-muted"
                                        title="Edit Payment"
                                        @click="openEdit(p)"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border border-rose-500/40 p-1.5 text-rose-600 hover:bg-rose-500/10"
                                        title="Delete Payment"
                                        @click="deleteTarget = { id: p.id, ref: p.payment_reference }"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!payments.data.length">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">No payments recorded yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Create Payment Modal -->
            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-lg rounded-xl border bg-background p-6 space-y-4 shadow-xl">
                    <h2 class="text-lg font-bold">Record Client Payment</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <label class="block text-xs font-medium mb-1">Client *</label>
                            <select v-model="form.client_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="">Select client...</option>
                                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.client_code }} — {{ c.name }}</option>
                            </select>
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Currency</label>
                                <select v-model="form.currency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="NGN">NGN</option>
                                    <option value="USD">USD</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Amount *</label>
                                <input v-model="form.amount" type="number" step="0.01" min="0.01" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Date *</label>
                                <input v-model="form.payment_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Allocate to Open Invoice (Optional)</label>
                            <select v-model="selectedInvoiceId" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="">Leave as unallocated client credit</option>
                                <option v-for="inv in clientInvoices" :key="inv.id" :value="inv.id">
                                    {{ inv.invoice_number }} (Balance: {{ inv.currency }} {{ Number(inv.outstanding_balance).toLocaleString() }})
                                </option>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Payment Method</label>
                                <select v-model="form.payment_method" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="cash">Cash</option>
                                    <option value="online">Online Payment</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Transaction Ref</label>
                                <input v-model="form.transaction_reference" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Record Payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Payment Dialog -->
            <Dialog :open="editingPayment !== null" @update:open="(val) => { if (!val) editingPayment = null; }">
                <DialogContent class="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Edit Payment — {{ editingPayment?.payment_reference }}</DialogTitle>
                        <DialogDescription>Update payment date, method, reference, amount, or notes.</DialogDescription>
                    </DialogHeader>
                    <form class="space-y-4 mt-2" @submit.prevent="submitEdit">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Amount ({{ editingPayment?.currency }}) *</label>
                                <input v-model="editForm.amount" type="number" step="0.01" min="0.01" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Payment Date *</label>
                                <input v-model="editForm.payment_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Payment Method</label>
                                <select v-model="editForm.payment_method" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="cash">Cash</option>
                                    <option value="online">Online Payment</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Transaction Ref</label>
                                <input v-model="editForm.transaction_reference" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Bank Details</label>
                            <input v-model="editForm.bank_details" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Notes</label>
                            <textarea v-model="editForm.notes" rows="2" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="editingPayment = null">Cancel</button>
                            <button type="submit" :disabled="editForm.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                :open="deleteTarget !== null"
                title="Delete Payment"
                :description="`Are you sure you want to delete ${deleteTarget?.ref ?? ''}? Any allocations to invoices will be reversed and invoice balances recalculated.`"
                confirm-label="Delete Payment"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTarget = null; }"
                @confirm="confirmDelete"
            />
        </div>
    </AppLayout>
</template>
