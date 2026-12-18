<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';

interface SaasProductItem {
    id: number;
    name: string;
    target_audience: string | null;
    description: string | null;
    supported_billing_cycles: string[] | null;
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
    is_active: boolean;
    is_public: boolean;
    subscriptions_count?: number;
}

defineProps<{
    products: SaasProductItem[];
}>();

const showModal = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    target_audience: '',
    description: '',
    supported_billing_cycles: ['annual', 'termly', 'quarterly', 'monthly'] as string[],
    default_setup_fee: '0',
    usd_setup_fee: '',
    default_annual_fee: '0',
    usd_annual_fee: '',
    default_termly_fee: '0',
    usd_termly_fee: '',
    default_quarterly_fee: '0',
    usd_quarterly_fee: '',
    default_monthly_fee: '0',
    usd_monthly_fee: '',
    default_hosting_fee: '0',
    usd_hosting_fee: '',
    default_domain_fee: '0',
    usd_domain_fee: '',
    default_ssl_fee: '0',
    usd_ssl_fee: '',
    default_maintenance_fee: '0',
    usd_maintenance_fee: '',
    is_active: true,
    is_public: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.supported_billing_cycles = ['annual', 'termly', 'quarterly', 'monthly'];
    form.is_active = true;
    form.is_public = true;
    showModal.value = true;
};

const openEdit = (p: SaasProductItem) => {
    editingId.value = p.id;
    form.name = p.name;
    form.target_audience = p.target_audience ?? '';
    form.description = p.description ?? '';
    form.supported_billing_cycles = p.supported_billing_cycles ?? ['annual'];
    form.default_setup_fee = p.default_setup_fee;
    form.usd_setup_fee = p.usd_setup_fee ?? '';
    form.default_annual_fee = p.default_annual_fee;
    form.usd_annual_fee = p.usd_annual_fee ?? '';
    form.default_termly_fee = p.default_termly_fee;
    form.usd_termly_fee = p.usd_termly_fee ?? '';
    form.default_quarterly_fee = p.default_quarterly_fee;
    form.usd_quarterly_fee = p.usd_quarterly_fee ?? '';
    form.default_monthly_fee = p.default_monthly_fee;
    form.usd_monthly_fee = p.usd_monthly_fee ?? '';
    form.default_hosting_fee = p.default_hosting_fee;
    form.usd_hosting_fee = p.usd_hosting_fee ?? '';
    form.default_domain_fee = p.default_domain_fee;
    form.usd_domain_fee = p.usd_domain_fee ?? '';
    form.default_ssl_fee = p.default_ssl_fee;
    form.usd_ssl_fee = p.usd_ssl_fee ?? '';
    form.default_maintenance_fee = p.default_maintenance_fee;
    form.usd_maintenance_fee = p.usd_maintenance_fee ?? '';
    form.is_active = p.is_active;
    form.is_public = p.is_public;
    showModal.value = true;
};

const submit = () => {
    if (editingId.value) {
        form.put(`/admin/saas-products/${editingId.value}`, { onSuccess: () => { showModal.value = false; } });
    } else {
        form.post('/admin/saas-products', { onSuccess: () => { showModal.value = false; } });
    }
};

const deleteTargetId = ref<number | null>(null);
const deleting = ref(false);

const promptDeleteProduct = (id: number) => {
    deleteTargetId.value = id;
};

const confirmDeleteProduct = () => {
    if (deleteTargetId.value === null) {
        return;
    }
    deleting.value = true;
    router.delete(`/admin/saas-products/${deleteTargetId.value}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTargetId.value = null;
        },
    });
};
</script>

<template>
    <AppLayout>
        <Head title="SaaS Product Catalog" />

        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">SaaS Product Catalog</h1>
                    <p class="text-sm text-muted-foreground">Manage your reusable SaaS applications and default NGN/USD bundle pricing.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" />
                    Add SaaS Product
                </button>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Product / Audience</th>
                            <th class="px-4 py-3">Setup (₦ / $)</th>
                            <th class="px-4 py-3">Annual / Termly (₦)</th>
                            <th class="px-4 py-3">Deployments</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="p in products" :key="p.id">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ p.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ p.target_audience || 'General' }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">
                                <div>₦{{ Number(p.default_setup_fee).toLocaleString() }}</div>
                                <div class="text-muted-foreground">{{ p.usd_setup_fee ? `$${Number(p.usd_setup_fee).toLocaleString()}` : '—' }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">
                                <div>Ann: ₦{{ Number(p.default_annual_fee).toLocaleString() }}</div>
                                <div class="text-muted-foreground">Term: ₦{{ Number(p.default_termly_fee).toLocaleString() }}</div>
                            </td>
                            <td class="px-4 py-3">{{ p.subscriptions_count ?? 0 }}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" class="text-xs font-medium hover:underline" @click="openEdit(p)">Edit</button>
                                <button type="button" class="text-xs font-medium text-rose-600 hover:underline" @click="promptDeleteProduct(p.id)">Archive</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-3xl rounded-xl border bg-background p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                    <h2 class="text-lg font-bold">{{ editingId ? 'Edit SaaS Product' : 'Add SaaS Product' }}</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Product Name *</label>
                                <input v-model="form.name" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Target Audience</label>
                                <input v-model="form.target_audience" type="text" placeholder="e.g. Primary & Secondary Schools" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Description</label>
                            <textarea v-model="form.description" rows="2" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>

                        <div class="border-t pt-3">
                            <h3 class="text-xs font-semibold uppercase text-muted-foreground mb-2">Default Setup &amp; SaaS Cycle Fees</h3>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs">
                                <div><label>Setup (₦)</label><input v-model="form.default_setup_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Annual (₦)</label><input v-model="form.default_annual_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Termly (₦)</label><input v-model="form.default_termly_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Quarterly (₦)</label><input v-model="form.default_quarterly_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Monthly (₦)</label><input v-model="form.default_monthly_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Setup ($)</label><input v-model="form.usd_setup_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Annual ($)</label><input v-model="form.usd_annual_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Termly ($)</label><input v-model="form.usd_termly_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Quarterly ($)</label><input v-model="form.usd_quarterly_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Monthly ($)</label><input v-model="form.usd_monthly_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                            </div>
                        </div>

                        <div class="border-t pt-3">
                            <h3 class="text-xs font-semibold uppercase text-muted-foreground mb-2">Default Infrastructure Add-ons</h3>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                                <div><label>Hosting (₦)</label><input v-model="form.default_hosting_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Domain (₦)</label><input v-model="form.default_domain_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>SSL (₦)</label><input v-model="form.default_ssl_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Maintenance (₦)</label><input v-model="form.default_maintenance_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Hosting ($)</label><input v-model="form.usd_hosting_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Domain ($)</label><input v-model="form.usd_domain_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>SSL ($)</label><input v-model="form.usd_ssl_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                                <div><label>Maintenance ($)</label><input v-model="form.usd_maintenance_fee" type="number" step="0.01" class="w-full rounded border bg-background px-2 py-1" /></div>
                            </div>
                        </div>

                        <div class="flex items-center gap-6 text-sm">
                            <label class="inline-flex items-center gap-2"><input v-model="form.is_active" type="checkbox" /> Active</label>
                            <label class="inline-flex items-center gap-2"><input v-model="form.is_public" type="checkbox" /> Show on Public /products Page</label>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Save Product
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <ConfirmDialog
                :open="deleteTargetId !== null"
                title="Archive SaaS Product"
                description="Are you sure you want to archive this SaaS product? Existing subscriptions will remain intact."
                confirm-label="Archive"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTargetId = null; }"
                @confirm="confirmDeleteProduct"
            />
        </div>
    </AppLayout>
</template>
