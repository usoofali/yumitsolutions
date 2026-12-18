<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BellRing, Download, Mail, MessageCircle } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    invoice: {
        id: number;
        invoice_number: string;
        invoice_date: string;
        due_date: string | null;
        currency: string;
        subtotal: string;
        discount_amount: string;
        tax_rate: string;
        tax_amount: string;
        total_payable: string;
        amount_paid: string;
        outstanding_balance: string;
        status: string;
        client: { id: number; client_code: string; name: string; email: string | null; whatsapp_number: string | null; phone: string | null };
        quotation?: { id: number; quotation_number: string } | null;
        items: Array<{ id: number; description: string; quantity: string; unit_price: string; line_total: string }>;
        payment_allocations: Array<{
            id: number;
            allocated_amount: string;
            payment: { id: number; payment_reference: string; payment_date: string; payment_method: string };
        }>;
        credit_notes: Array<{ id: number; credit_note_number: string; amount: string; reason: string; issued_at: string }>;
    };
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

const whatsappReminderUrl = computed(() => {
    const raw = props.invoice.client.whatsapp_number || props.invoice.client.phone || '';
    const digits = raw.replace(/\D+/g, '');
    if (!digits) return null;
    const text = encodeURIComponent(
        `Hello ${props.invoice.client.name}, this is a reminder regarding Invoice ${props.invoice.invoice_number} with outstanding balance ${props.invoice.currency} ${Number(props.invoice.outstanding_balance).toLocaleString()}.`,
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
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="invoice.invoice_number" />

        <div class="p-6 max-w-5xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs font-semibold text-emerald-600 uppercase">{{ invoice.status.replace('_', ' ') }}</div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ invoice.invoice_number }}</h1>
                    <Link :href="`/admin/clients/${invoice.client.id}`" class="text-sm text-muted-foreground hover:underline">
                        {{ invoice.client.client_code }} — {{ invoice.client.name }}
                    </Link>
                </div>
                <div class="flex flex-wrap gap-2">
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
                        class="inline-flex items-center gap-1.5 rounded-md border border-emerald-500/40 px-3 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-50"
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
                        <div class="flex justify-between text-emerald-700"><dt>Amount Paid</dt><dd class="font-mono">{{ invoice.currency }} {{ Number(invoice.amount_paid).toLocaleString() }}</dd></div>
                        <div class="flex justify-between font-bold border-t pt-1.5"><dt>Outstanding Balance</dt><dd class="font-mono">{{ invoice.currency }} {{ Number(invoice.outstanding_balance).toLocaleString() }}</dd></div>
                    </dl>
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
    </AppLayout>
</template>
