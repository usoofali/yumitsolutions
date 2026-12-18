<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, Download } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    quotation: {
        id: number;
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
        client: { id: number; client_code: string; name: string; email: string | null };
        items: Array<{ id: number; description: string; quantity: string; unit_price: string; line_total: string }>;
        invoice?: { id: number; invoice_number: string } | null;
    };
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
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="quotation.quotation_number" />

        <div class="p-6 max-w-5xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs font-semibold text-emerald-600 uppercase">{{ quotation.status }}</div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ quotation.quotation_number }}</h1>
                    <Link :href="`/admin/clients/${quotation.client.id}`" class="text-sm text-muted-foreground hover:underline">
                        {{ quotation.client.client_code }} — {{ quotation.client.name }}
                    </Link>
                </div>
                <div class="flex flex-wrap gap-2">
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
                        class="rounded-md border border-emerald-600 px-3 py-2 text-xs font-medium text-emerald-700"
                        @click="updateStatus('accepted')"
                    >
                        Mark Accepted
                    </button>
                    <Link
                        v-if="quotation.invoice"
                        :href="`/admin/invoices/${quotation.invoice.id}`"
                        class="inline-flex items-center gap-1.5 rounded-md bg-emerald-600 px-3 py-2 text-xs font-medium text-white"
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
    </AppLayout>
</template>
