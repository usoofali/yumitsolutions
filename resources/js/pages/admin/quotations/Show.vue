<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowRight, Download, Pencil, Trash2 } from '@lucide/vue';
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
    quotation: {
        id: number;
        client_id: number;
        project_id: number | null;
        quotation_number: string;
        quotation_date: string;
        valid_until: string | null;
        currency: string;
        subtotal: string;
        discount_amount: string;
        tax_rate: string;
        tax_amount: string;
        grand_total: string;
        status: string;
        payment_terms: string | null;
        terms_and_conditions: string | null;
        notes: string | null;
        client: { id: number; client_code: string; name: string; email: string | null };
        items: Array<{
            id: number;
            service_id: number | null;
            description: string;
            quantity: string;
            unit_price: string;
            line_total: string;
        }>;
        invoice?: { id: number; invoice_number: string } | null;
    };
    clients: Array<{ id: number; client_code: string; name: string }>;
    projects: Array<{ id: number; client_id: number; project_code: string; title: string }>;
    services: Array<{ id: number; name: string; default_price: string | null; currency: string }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Quotations', href: '/admin/quotations' },
    { title: props.quotation.quotation_number, href: `/admin/quotations/${props.quotation.id}` },
];

const updateStatus = (status: string) => {
    router.patch(`/admin/quotations/${props.quotation.id}/status`, { status });
};

const convertToInvoice = () => {
    router.post(`/admin/quotations/${props.quotation.id}/convert`);
};

const showEditModal = ref(false);

const editForm = useForm({
    client_id: props.quotation.client_id,
    project_id: (props.quotation.project_id ?? '') as number | string,
    quotation_date: props.quotation.quotation_date.slice(0, 10),
    valid_until: props.quotation.valid_until ? props.quotation.valid_until.slice(0, 10) : '',
    currency: props.quotation.currency,
    discount_amount: props.quotation.discount_amount,
    tax_rate: props.quotation.tax_rate,
    payment_terms: props.quotation.payment_terms ?? '',
    terms_and_conditions: props.quotation.terms_and_conditions ?? '',
    notes: props.quotation.notes ?? '',
    items: props.quotation.items.map((i) => ({
        service_id: (i.service_id ?? '') as number | string,
        description: i.description,
        quantity: Number(i.quantity),
        unit_price: i.unit_price,
    })),
});

const openEditModal = () => {
    editForm.clearErrors();
    editForm.client_id = props.quotation.client_id;
    editForm.project_id = props.quotation.project_id ?? '';
    editForm.quotation_date = props.quotation.quotation_date.slice(0, 10);
    editForm.valid_until = props.quotation.valid_until ? props.quotation.valid_until.slice(0, 10) : '';
    editForm.currency = props.quotation.currency;
    editForm.discount_amount = props.quotation.discount_amount;
    editForm.tax_rate = props.quotation.tax_rate;
    editForm.payment_terms = props.quotation.payment_terms ?? '';
    editForm.terms_and_conditions = props.quotation.terms_and_conditions ?? '';
    editForm.notes = props.quotation.notes ?? '';
    editForm.items = props.quotation.items.map((i) => ({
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
    editForm.put(`/admin/quotations/${props.quotation.id}`, {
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
    router.delete(`/admin/quotations/${props.quotation.id}`, {
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="quotation.quotation_number" />

        <div class="p-6 max-w-5xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs font-semibold text-orange-600 uppercase">{{ quotation.status.replace('_', ' ') }}</div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ quotation.quotation_number }}</h1>
                    <Link :href="`/admin/clients/${quotation.client.id}`" class="text-sm text-muted-foreground hover:underline">
                        {{ quotation.client.name }}
                    </Link>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="quotation.status !== 'converted'"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                        @click="openEditModal"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                        Edit
                    </button>
                    <a
                        :href="`/admin/quotations/${quotation.id}/pdf`"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                    >
                        <Download class="h-3.5 w-3.5" />
                        Download PDF
                    </a>
                    <button
                        v-if="quotation.status === 'draft'"
                        type="button"
                        class="rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                        @click="updateStatus('sent')"
                    >
                        Mark Sent
                    </button>
                    <button
                        v-if="['draft', 'sent'].includes(quotation.status)"
                        type="button"
                        class="rounded-md border border-emerald-600 px-3 py-2 text-xs font-medium text-orange-700"
                        @click="updateStatus('accepted')"
                    >
                        Mark Accepted
                    </button>
                    <Link
                        v-if="quotation.invoice"
                        :href="`/admin/invoices/${quotation.invoice.id}`"
                        class="inline-flex items-center gap-1.5 rounded-md bg-orange-600 px-3 py-2 text-xs font-medium text-white"
                    >
                        View Invoice {{ quotation.invoice.invoice_number }}
                    </Link>
                    <button
                        v-else-if="quotation.status !== 'converted'"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md bg-primary px-3 py-2 text-xs font-medium text-primary-foreground"
                        @click="convertToInvoice"
                    >
                        Convert to Invoice
                        <ArrowRight class="h-3.5 w-3.5" />
                    </button>
                    <button
                        v-if="quotation.status !== 'converted' && !quotation.invoice"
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
                            <th class="px-4 py-3 text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="item in quotation.items" :key="item.id">
                            <td class="px-4 py-3">{{ item.description }}</td>
                            <td class="px-4 py-3 text-right font-mono">{{ item.quantity }}</td>
                            <td class="px-4 py-3 text-right font-mono">{{ quotation.currency }} {{ Number(item.unit_price).toLocaleString() }}</td>
                            <td class="px-4 py-3 text-right font-mono">{{ quotation.currency }} {{ Number(item.line_total).toLocaleString() }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="border-t bg-muted/20 p-4 flex justify-end">
                    <dl class="w-64 space-y-1.5 text-sm">
                        <div class="flex justify-between"><dt>Subtotal</dt><dd class="font-mono">{{ quotation.currency }} {{ Number(quotation.subtotal).toLocaleString() }}</dd></div>
                        <div class="flex justify-between"><dt>Discount</dt><dd class="font-mono">- {{ quotation.currency }} {{ Number(quotation.discount_amount).toLocaleString() }}</dd></div>
                        <div class="flex justify-between"><dt>Tax ({{ quotation.tax_rate }}%)</dt><dd class="font-mono">{{ quotation.currency }} {{ Number(quotation.tax_amount).toLocaleString() }}</dd></div>
                        <div class="flex justify-between font-bold border-t pt-1.5"><dt>Grand Total</dt><dd class="font-mono">{{ quotation.currency }} {{ Number(quotation.grand_total).toLocaleString() }}</dd></div>
                    </dl>
                </div>
            </div>
        </div>

        <Dialog :open="showEditModal" @update:open="(val) => { showEditModal = val; }">
            <DialogContent class="sm:max-w-3xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Edit Quotation — {{ quotation.quotation_number }}</DialogTitle>
                    <DialogDescription>Update dates, currency, line items, discount, tax, and terms.</DialogDescription>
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
                            <label class="block text-xs font-medium mb-1">Quotation Date *</label>
                            <input v-model="editForm.quotation_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Valid Until</label>
                            <input v-model="editForm.valid_until" type="date" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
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

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Payment Terms</label>
                            <input v-model="editForm.payment_terms" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Notes</label>
                            <input v-model="editForm.notes" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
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
            title="Delete Quotation"
            :description="`Are you sure you want to delete ${quotation.quotation_number}? This action cannot be undone.`"
            confirm-label="Delete"
            :processing="deleting"
            @update:open="(val) => { showDeleteDialog = val; }"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
