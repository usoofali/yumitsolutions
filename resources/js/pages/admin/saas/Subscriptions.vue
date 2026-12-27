<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus, Search, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface ProductOption {
    id: number;
    name: string;
    default_setup_fee: string;
    usd_setup_fee: string | null;
    default_annual_fee: string;
    usd_annual_fee: string | null;
    default_termly_fee: string;
    usd_termly_fee: string | null;
    default_quarterly_fee: string;
    usd_quarterly_fee: string | null;
    default_monthly_fee: string;
    usd_monthly_fee: string | null;
    default_hosting_fee: string;
    usd_hosting_fee: string | null;
    default_domain_fee: string;
    usd_domain_fee: string | null;
    default_ssl_fee: string;
    usd_ssl_fee: string | null;
    default_maintenance_fee: string;
    usd_maintenance_fee: string | null;
}

const props = defineProps<{
    subscriptions: {
        data: Array<{
            id: number;
            subscription_code: string;
            instance_domain: string | null;
            billing_cycle: string;
            currency: string;
            subscription_fee: string;
            next_billing_date: string;
            domain_expiry_date: string | null;
            status: string;
            client?: { id: number; name: string } | null;
            product?: { id: number; name: string } | null;
        }>;
    };
    clients: Array<{ id: number; client_code: string; name: string }>;
    products: ProductOption[];
    filters?: {
        status?: string;
        search?: string;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'SaaS Subscriptions', href: '/admin/saas-subscriptions' },
];

const searchFilter = ref(props.filters?.search ?? '');
const statusFilter = ref(props.filters?.status ?? '');

const applyFilters = () => {
    router.get(
        '/admin/saas-subscriptions',
        {
            search: searchFilter.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const showModal = ref(false);

const addMonths = (dateStr: string, months: number) => {
    if (!dateStr) return '';
    const d = new Date(`${dateStr.slice(0, 10)}T00:00:00`);
    if (Number.isNaN(d.getTime())) return '';
    d.setMonth(d.getMonth() + months);
    return d.toISOString().slice(0, 10);
};

const cycleMonths = (cycle: string) => {
    if (cycle === 'termly') return 4;
    if (cycle === 'quarterly') return 3;
    if (cycle === 'monthly') return 1;
    return 12;
};

const initialStart = new Date().toISOString().slice(0, 10);

const form = useForm({
    client_id: '' as number | string,
    saas_product_id: '' as number | string,
    instance_domain: '',
    billing_cycle: 'annual',
    currency: 'NGN',
    setup_fee: '0',
    subscription_fee: '0',
    hosting_fee: '0',
    domain_fee: '0',
    ssl_fee: '0',
    maintenance_fee: '0',
    start_date: initialStart,
    current_period_end: addMonths(initialStart, 12),
    next_billing_date: addMonths(initialStart, 12),
    domain_expiry_date: '',
    ssl_expiry_date: '',
    status: 'active',
    notes: '',
});

const syncSuggestedDates = () => {
    if (!form.start_date) return;
    const end = addMonths(form.start_date, cycleMonths(form.billing_cycle));
    form.current_period_end = end;
    form.next_billing_date = end;
};

const autoFillDefaults = () => {
    const prod = props.products.find((p) => String(p.id) === String(form.saas_product_id));
    if (!prod) return;
    const isUsd = form.currency === 'USD';
    form.setup_fee = (isUsd ? prod.usd_setup_fee : prod.default_setup_fee) ?? '0';
    form.hosting_fee = (isUsd ? prod.usd_hosting_fee : prod.default_hosting_fee) ?? '0';
    form.domain_fee = (isUsd ? prod.usd_domain_fee : prod.default_domain_fee) ?? '0';
    form.ssl_fee = (isUsd ? prod.usd_ssl_fee : prod.default_ssl_fee) ?? '0';
    form.maintenance_fee = (isUsd ? prod.usd_maintenance_fee : prod.default_maintenance_fee) ?? '0';

    const cycleFeeMap: Record<string, string | null> = {
        annual: isUsd ? prod.usd_annual_fee : prod.default_annual_fee,
        termly: isUsd ? prod.usd_termly_fee : prod.default_termly_fee,
        quarterly: isUsd ? prod.usd_quarterly_fee : prod.default_quarterly_fee,
        monthly: isUsd ? prod.usd_monthly_fee : prod.default_monthly_fee,
    };
    form.subscription_fee = cycleFeeMap[form.billing_cycle] ?? '0';
};

const onCycleChange = () => {
    autoFillDefaults();
    syncSuggestedDates();
};

const submit = () => {
    form.post('/admin/saas-subscriptions', {
        onSuccess: () => {
            showModal.value = false;
        },
    });
};

const deleteTarget = ref<{ id: number; code: string } | null>(null);
const deleting = ref(false);

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/admin/saas-subscriptions/${deleteTarget.value.id}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="SaaS Subscriptions" />

        <div class="p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">SaaS Client Subscriptions</h1>
                    <p class="text-sm text-muted-foreground">Track deployed school/college instances, billing cycles, domains, SSL, and renewals.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground self-start"
                    @click="showModal = true"
                >
                    <Plus class="h-4 w-4" />
                    New Deployment
                </button>
            </div>

            <!-- Filters -->
            <form class="flex flex-wrap items-center gap-3" @submit.prevent="applyFilters">
                <div class="relative flex-1 min-w-56 max-w-sm">
                    <Search class="h-4 w-4 text-muted-foreground absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="searchFilter"
                        type="search"
                        placeholder="Search code, domain, client, or product..."
                        class="w-full rounded-md border bg-background pl-9 pr-3 py-2 text-sm"
                    />
                </div>
                <select
                    v-model="statusFilter"
                    class="rounded-md border bg-background px-3 py-2 text-sm"
                    @change="applyFilters"
                >
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="trial">Trial</option>
                    <option value="past_due">Past Due</option>
                    <option value="suspended">Suspended</option>
                    <option value="cancelled">Cancelled</option>
                </select>
                <button type="submit" class="rounded-md border px-3 py-2 text-sm font-medium hover:bg-muted">
                    Filter
                </button>
            </form>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Code / Cycle</th>
                            <th class="px-4 py-3">Client / Domain</th>
                            <th class="px-4 py-3">Product</th>
                            <th class="px-4 py-3">Next Renewal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="s in subscriptions.data" :key="s.id">
                            <td class="px-4 py-3">
                                <Link :href="`/admin/saas-subscriptions/${s.id}`" class="font-mono text-xs font-semibold hover:underline">{{ s.subscription_code }}</Link>
                                <div class="text-xs text-muted-foreground capitalize">{{ s.billing_cycle }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ s.client?.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ s.instance_domain || '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ s.product?.name }}</td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-mono">{{ s.next_billing_date.slice(0, 10) }}</div>
                                <div v-if="s.domain_expiry_date" class="text-muted-foreground">Dom: {{ s.domain_expiry_date.slice(0, 10) }}</div>
                            </td>
                            <td class="px-4 py-3 capitalize">{{ s.status.replace('_', ' ') }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link :href="`/admin/saas-subscriptions/${s.id}`" class="rounded-md border px-3 py-1 text-xs font-medium hover:bg-muted">
                                        Manage
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border border-rose-500/40 p-1.5 text-rose-600 hover:bg-rose-500/10"
                                        title="Delete Subscription"
                                        @click="deleteTarget = { id: s.id, code: s.subscription_code }"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!subscriptions.data.length">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">No SaaS deployments found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-2xl rounded-xl border bg-background p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                    <h2 class="text-lg font-bold">Register SaaS Deployment</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Client *</label>
                                <select v-model="form.client_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="">Select client...</option>
                                    <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.client_code }} — {{ c.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">SaaS Product *</label>
                                <select v-model="form.saas_product_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" @change="autoFillDefaults">
                                    <option value="">Select product...</option>
                                    <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Instance Domain</label>
                                <input v-model="form.instance_domain" type="text" placeholder="portal.school.edu.ng" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Billing Cycle</label>
                                <select v-model="form.billing_cycle" class="w-full rounded-md border bg-background px-3 py-2 text-sm" @change="onCycleChange">
                                    <option value="annual">Annual (12 mo)</option>
                                    <option value="termly">Termly (4 mo)</option>
                                    <option value="quarterly">Quarterly (3 mo)</option>
                                    <option value="monthly">Monthly (1 mo)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Currency</label>
                                <select v-model="form.currency" class="w-full rounded-md border bg-background px-3 py-2 text-sm" @change="autoFillDefaults">
                                    <option value="NGN">NGN (₦)</option>
                                    <option value="USD">USD ($)</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                            <div><label>Setup Fee</label><input v-model="form.setup_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1.5" /></div>
                            <div><label>SaaS Usage Fee</label><input v-model="form.subscription_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1.5" /></div>
                            <div><label>Hosting Fee</label><input v-model="form.hosting_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1.5" /></div>
                            <div><label>Domain Fee</label><input v-model="form.domain_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1.5" /></div>
                            <div><label>SSL Fee</label><input v-model="form.ssl_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1.5" /></div>
                            <div><label>Maintenance Fee</label><input v-model="form.maintenance_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1.5" /></div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <label>Start Date *</label>
                                <input v-model="form.start_date" type="date" required class="w-full rounded border bg-background px-2 py-1.5" @change="syncSuggestedDates" />
                            </div>
                            <div><label>Period End *</label><input v-model="form.current_period_end" type="date" required class="w-full rounded border bg-background px-2 py-1.5" /></div>
                            <div><label>Next Billing Date *</label><input v-model="form.next_billing_date" type="date" required class="w-full rounded border bg-background px-2 py-1.5" /></div>
                            <div><label>Domain Expiry</label><input v-model="form.domain_expiry_date" type="date" class="w-full rounded border bg-background px-2 py-1.5" /></div>
                            <div><label>SSL Expiry</label><input v-model="form.ssl_expiry_date" type="date" class="w-full rounded border bg-background px-2 py-1.5" /></div>
                            <div>
                                <label>Status</label>
                                <select v-model="form.status" class="w-full rounded border bg-background px-2 py-1.5">
                                    <option value="active">Active</option>
                                    <option value="trial">Trial</option>
                                    <option value="past_due">Past Due</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Notes</label>
                            <textarea v-model="form.notes" rows="2" placeholder="Deployment notes, custom terms..." class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Create Deployment
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <ConfirmDialog
                :open="deleteTarget !== null"
                title="Delete SaaS Subscription"
                :description="`Are you sure you want to delete ${deleteTarget?.code ?? ''}? Existing invoices and quotations will remain intact.`"
                confirm-label="Delete"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTarget = null; }"
                @confirm="confirmDelete"
            />
        </div>
    </AppLayout>
</template>
