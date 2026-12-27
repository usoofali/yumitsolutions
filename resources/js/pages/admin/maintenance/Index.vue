<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    contracts: {
        data: Array<{
            id: number;
            contract_reference: string;
            managed_application: string;
            contract_type: string;
            renewal_date: string;
            amount: string;
            billing_frequency: string;
            currency: string;
            status: string;
            client?: { id: number; client_code: string; name: string } | null;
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
];

const showModal = ref(false);

const form = useForm({
    client_id: '' as number | string,
    project_id: '' as number | string,
    maintenance_package_id: '' as number | string,
    managed_application: '',
    contract_type: 'Professional Care',
    start_date: new Date().toISOString().slice(0, 10),
    end_date: '',
    renewal_date: '',
    amount: '150000',
    billing_frequency: 'monthly',
    currency: 'NGN',
    scope_of_support: '',
    service_level: '12-hour SLA response',
    status: 'active',
});

const clientProjects = computed(() =>
    props.projects.filter((p) => String(p.client_id) === String(form.client_id)),
);

const applyPackage = (pkgId: string) => {
    const pkg = props.packages.find((p) => String(p.id) === pkgId);
    if (pkg) {
        form.contract_type = pkg.name;
        form.currency = pkg.currency;
        form.amount = form.billing_frequency === 'annual' ? pkg.default_annual_price : pkg.default_monthly_price;
        form.service_level = `${pkg.sla_response_hours}-hour SLA response`;
    }
};

const submit = () => {
    form.post('/admin/maintenance', {
        onSuccess: () => {
            showModal.value = false;
        },
    });
};

const deleteTarget = ref<{ id: number; ref: string } | null>(null);
const deleting = ref(false);

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/admin/maintenance/${deleteTarget.value.id}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Maintenance Contracts" />

        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Maintenance &amp; Support Contracts</h1>
                    <p class="text-sm text-muted-foreground">Manage ongoing retainers, renewal schedules, and recurring billing.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="showModal = true"
                >
                    <Plus class="h-4 w-4" />
                    New Contract
                </button>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Ref / Renewal</th>
                            <th class="px-4 py-3">Client &amp; Application</th>
                            <th class="px-4 py-3">Package / Billing</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="c in contracts.data" :key="c.id">
                            <td class="px-4 py-3">
                                <Link :href="`/admin/maintenance/${c.id}`" class="font-mono text-xs font-semibold hover:underline">{{ c.contract_reference }}</Link>
                                <div class="text-xs text-muted-foreground">Renews: {{ c.renewal_date.slice(0, 10) }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ c.managed_application }}</div>
                                <div class="text-xs text-muted-foreground">{{ c.client?.name }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs font-medium">{{ c.contract_type }}</div>
                                <div class="font-mono text-xs text-muted-foreground">{{ c.currency }} {{ Number(c.amount).toLocaleString() }} / {{ c.billing_frequency }}</div>
                            </td>
                            <td class="px-4 py-3 capitalize">{{ c.status.replace('_', ' ') }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link :href="`/admin/maintenance/${c.id}`" class="rounded-md border px-3 py-1 text-xs font-medium hover:bg-muted">
                                        Open
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border border-rose-500/40 p-1.5 text-rose-600 hover:bg-rose-500/10"
                                        title="Delete Contract"
                                        @click="deleteTarget = { id: c.id, ref: c.contract_reference }"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!contracts.data.length">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">No maintenance contracts registered yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-xl rounded-xl border bg-background p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                    <h2 class="text-lg font-bold">New Maintenance Contract</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Client *</label>
                                <select v-model="form.client_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="">Select client...</option>
                                    <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.client_code }} — {{ c.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Package Template</label>
                                <select
                                    v-model="form.maintenance_package_id"
                                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                    @change="(e) => applyPackage((e.target as HTMLSelectElement).value)"
                                >
                                    <option value="">Custom</option>
                                    <option v-for="p in packages" :key="p.id" :value="p.id">{{ p.name }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Managed Application / Website *</label>
                                <input v-model="form.managed_application" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Linked Project</label>
                                <select v-model="form.project_id" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="">None</option>
                                    <option v-for="p in clientProjects" :key="p.id" :value="p.id">{{ p.title }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Start Date *</label>
                                <input v-model="form.start_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">End Date *</label>
                                <input v-model="form.end_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Next Renewal *</label>
                                <input v-model="form.renewal_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Billing</label>
                                <select v-model="form.billing_frequency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="monthly">Monthly</option>
                                    <option value="quarterly">Quarterly</option>
                                    <option value="annual">Annual</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Currency</label>
                                <select v-model="form.currency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="NGN">NGN</option>
                                    <option value="USD">USD</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Amount *</label>
                                <input v-model="form.amount" type="number" step="0.01" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Create Contract
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <ConfirmDialog
                :open="deleteTarget !== null"
                title="Delete Maintenance Contract"
                :description="`Are you sure you want to delete ${deleteTarget?.ref ?? ''}? Linked tickets and invoices will remain intact.`"
                confirm-label="Delete"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTarget = null; }"
                @confirm="confirmDelete"
            />
        </div>
    </AppLayout>
</template>
