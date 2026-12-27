<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    quotations: {
        data: Array<{
            id: number;
            quotation_number: string;
            quotation_date: string;
            valid_until: string | null;
            currency: string;
            grand_total: string;
            status: string;
            client?: { id: number; client_code: string; name: string } | null;
        }>;
    };
    clients: Array<{ id: number; client_code: string; name: string }>;
    projects: Array<{ id: number; client_id: number; project_code: string; title: string }>;
    services: Array<{ id: number; name: string; default_price: string | null; currency: string }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Quotations', href: '/admin/quotations' },
];

const showModal = ref(false);

const form = useForm({
    client_id: '' as number | string,
    project_id: '' as number | string,
    quotation_date: new Date().toISOString().slice(0, 10),
    valid_until: '',
    currency: 'NGN',
    discount_amount: '0',
    tax_rate: '7.5',
    payment_terms: '50% upfront, 50% on delivery.',
    terms_and_conditions: '',
    items: [{ service_id: '' as number | string, description: '', quantity: 1, unit_price: '0' }],
});

const clientProjects = computed(() =>
    props.projects.filter((p) => String(p.client_id) === String(form.client_id)),
);

const addItem = () => {
    form.items.push({ service_id: '', description: '', quantity: 1, unit_price: '0' });
};

const removeItem = (idx: number) => {
    if (form.items.length > 1) {
        form.items.splice(idx, 1);
    }
};

const selectService = (idx: number, serviceId: string) => {
    const svc = props.services.find((s) => String(s.id) === serviceId);
    if (svc) {
        form.items[idx].description = svc.name;
        if (svc.default_price) {
            form.items[idx].unit_price = svc.default_price;
        }
    }
};

const submit = () => {
    form.post('/admin/quotations', {
        onSuccess: () => {
            showModal.value = false;
        },
    });
};

const deleteTarget = ref<{ id: number; number: string } | null>(null);
const deleting = ref(false);

const confirmDelete = () => {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/admin/quotations/${deleteTarget.value.id}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Quotations" />

        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Quotations</h1>
                    <p class="text-sm text-muted-foreground">Prepare, issue, and convert client quotations into invoices.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="showModal = true"
                >
                    <Plus class="h-4 w-4" />
                    New Quotation
                </button>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Quotation # / Date</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Total</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="q in quotations.data" :key="q.id">
                            <td class="px-4 py-3">
                                <Link :href="`/admin/quotations/${q.id}`" class="font-mono text-xs font-semibold hover:underline">{{ q.quotation_number }}</Link>
                                <div class="text-xs text-muted-foreground">{{ q.quotation_date.slice(0, 10) }}</div>
                            </td>
                            <td class="px-4 py-3">{{ q.client?.name }}</td>
                            <td class="px-4 py-3 capitalize text-xs">{{ q.status.replace('_', ' ') }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ q.currency }} {{ Number(q.grand_total).toLocaleString() }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <Link :href="`/admin/quotations/${q.id}`" class="rounded-md border px-3 py-1 text-xs font-medium hover:bg-muted">
                                        Open
                                    </Link>
                                    <button
                                        v-if="q.status !== 'converted'"
                                        type="button"
                                        class="inline-flex items-center rounded-md border border-rose-500/40 p-1.5 text-rose-600 hover:bg-rose-500/10"
                                        title="Delete Quotation"
                                        @click="deleteTarget = { id: q.id, number: q.quotation_number }"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!quotations.data.length">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">No quotations created yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-3xl rounded-xl border bg-background p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                    <h2 class="text-lg font-bold">Create Quotation</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Client *</label>
                                <select v-model="form.client_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="">Select client...</option>
                                    <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Project (Optional)</label>
                                <select v-model="form.project_id" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="">None</option>
                                    <option v-for="p in clientProjects" :key="p.id" :value="p.id">{{ p.project_code }} — {{ p.title }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Currency</label>
                                <select v-model="form.currency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="NGN">NGN</option>
                                    <option value="USD">USD</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Quotation Date *</label>
                                <input v-model="form.quotation_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Valid Until</label>
                                <input v-model="form.valid_until" type="date" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Discount</label>
                                <input v-model="form.discount_amount" type="number" step="0.01" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Tax Rate (%)</label>
                                <input v-model="form.tax_rate" type="number" step="0.01" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-semibold uppercase">Line Items</label>
                                <button type="button" class="text-xs font-medium text-orange-600 hover:underline" @click="addItem">+ Add Item</button>
                            </div>
                            <div v-for="(item, idx) in form.items" :key="idx" class="grid sm:grid-cols-12 gap-2 items-center">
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
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Create Quotation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <ConfirmDialog
                :open="deleteTarget !== null"
                title="Delete Quotation"
                :description="`Are you sure you want to delete ${deleteTarget?.number ?? ''}? This action cannot be undone.`"
                confirm-label="Delete"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTarget = null; }"
                @confirm="confirmDelete"
            />
        </div>
    </AppLayout>
</template>
