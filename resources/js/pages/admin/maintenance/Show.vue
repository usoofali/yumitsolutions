<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { BellRing, FilePlus2 } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    contract: {
        id: number;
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
        client: { id: number; client_code: string; name: string };
        tickets: Array<{
            id: number;
            ticket_reference: string;
            title: string;
            priority: string;
            status: string;
        }>;
    };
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
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="contract.contract_reference" />

        <div class="p-6 max-w-5xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs font-semibold text-emerald-600 uppercase">{{ contract.status.replace('_', ' ') }}</div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ contract.contract_reference }} — {{ contract.managed_application }}</h1>
                    <Link :href="`/admin/clients/${contract.client.id}`" class="text-sm text-muted-foreground hover:underline">
                        {{ contract.client.client_code }} — {{ contract.client.name }}
                    </Link>
                </div>
                <div class="flex flex-wrap gap-2">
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
    </AppLayout>
</template>
