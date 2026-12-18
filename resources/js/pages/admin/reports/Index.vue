<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    summary: {
        currency: string;
        total_invoiced: string;
        cash_received: string;
        outstanding_receivables: string;
        total_expenses: string;
        net_cash_flow: string;
        invoice_counts: { paid: number; partially_paid: number; overdue: number; issued: number };
        expenses_by_category: Array<{ category: string; total: string }>;
    };
    clients: Array<{ id: number; client_code: string; name: string }>;
    filters: { from: string; to: string; client_id: string | number; currency: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Financial Reports', href: '/admin/reports' },
];

const from = ref(props.filters.from);
const to = ref(props.filters.to);
const clientId = ref(props.filters.client_id);
const currency = ref(props.filters.currency);

const queryString = computed(() => {
    const params = new URLSearchParams();
    if (from.value) params.set('from', from.value);
    if (to.value) params.set('to', to.value);
    if (clientId.value) params.set('client_id', String(clientId.value));
    if (currency.value) params.set('currency', currency.value);
    return params.toString();
});

const applyFilters = () => {
    router.get('/admin/reports', {
        ...(from.value ? { from: from.value } : {}),
        ...(to.value ? { to: to.value } : {}),
        ...(clientId.value ? { client_id: clientId.value } : {}),
        currency: currency.value,
    }, { preserveState: true });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Financial Reports" />

        <div class="p-6 space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Operational Financial Reports</h1>
                    <p class="text-sm text-muted-foreground">
                        Invoiced value, cash received, outstanding receivables, and expenses reported separately per currency.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a :href="`/admin/reports/pdf?${queryString}`" class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted">
                        <Download class="h-3.5 w-3.5" />
                        Export PDF
                    </a>
                    <a :href="`/admin/reports/csv?${queryString}`" class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted">
                        <Download class="h-3.5 w-3.5" />
                        Export CSV
                    </a>
                </div>
            </div>

            <form class="flex flex-wrap items-end gap-3 rounded-xl border bg-card p-4" @submit.prevent="applyFilters">
                <div>
                    <label class="block text-xs font-medium mb-1">From</label>
                    <input v-model="from" type="date" class="rounded-md border bg-background px-3 py-1.5 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">To</label>
                    <input v-model="to" type="date" class="rounded-md border bg-background px-3 py-1.5 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Client</label>
                    <select v-model="clientId" class="rounded-md border bg-background px-3 py-1.5 text-sm">
                        <option value="">All Clients</option>
                        <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Currency</label>
                    <select v-model="currency" class="rounded-md border bg-background px-3 py-1.5 text-sm">
                        <option value="NGN">NGN</option>
                        <option value="USD">USD</option>
                    </select>
                </div>
                <button type="submit" class="rounded-md bg-primary px-4 py-1.5 text-sm font-medium text-primary-foreground">
                    Apply
                </button>
            </form>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">Total Invoiced</div>
                    <div class="mt-1 text-xl font-bold font-mono">{{ summary.currency }} {{ Number(summary.total_invoiced).toLocaleString() }}</div>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">Cash Received</div>
                    <div class="mt-1 text-xl font-bold font-mono text-emerald-600">{{ summary.currency }} {{ Number(summary.cash_received).toLocaleString() }}</div>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">Outstanding Receivables</div>
                    <div class="mt-1 text-xl font-bold font-mono text-amber-600">{{ summary.currency }} {{ Number(summary.outstanding_receivables).toLocaleString() }}</div>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">Recorded Expenses</div>
                    <div class="mt-1 text-xl font-bold font-mono text-rose-600">{{ summary.currency }} {{ Number(summary.total_expenses).toLocaleString() }}</div>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">Net Cash Flow</div>
                    <div class="mt-1 text-xl font-bold font-mono">{{ summary.currency }} {{ Number(summary.net_cash_flow).toLocaleString() }}</div>
                </div>
            </div>

            <div class="rounded-xl border bg-card p-6 space-y-3">
                <h2 class="font-semibold">Expenses by Category ({{ summary.currency }})</h2>
                <div v-if="summary.expenses_by_category.length" class="divide-y text-sm">
                    <div v-for="row in summary.expenses_by_category" :key="row.category" class="py-2 flex justify-between">
                        <span>{{ row.category }}</span>
                        <span class="font-mono">{{ summary.currency }} {{ Number(row.total).toLocaleString() }}</span>
                    </div>
                </div>
                <div v-else class="text-sm text-muted-foreground">No expenses recorded for this filter.</div>
            </div>
        </div>
    </AppLayout>
</template>
