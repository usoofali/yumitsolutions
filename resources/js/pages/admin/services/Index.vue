<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, ServiceItem } from '@/types';

defineProps<{
    services: { data: ServiceItem[] };
    categories: Array<{ id: number; name: string }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Service Catalog', href: '/admin/services' },
];

const showModal = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    service_category_id: '' as number | string,
    name: '',
    short_description: '',
    description: '',
    pricing_method: 'quotation',
    default_price: '',
    usd_price: '',
    currency: 'NGN',
    estimated_duration: '',
    is_featured: false,
    is_active: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.is_active = true;
    form.currency = 'NGN';
    form.pricing_method = 'quotation';
    showModal.value = true;
};

const openEdit = (svc: ServiceItem) => {
    editingId.value = svc.id;
    form.service_category_id = svc.service_category_id;
    form.name = svc.name;
    form.short_description = svc.short_description ?? '';
    form.description = svc.description ?? '';
    form.pricing_method = svc.pricing_method;
    form.default_price = svc.default_price ?? '';
    form.usd_price = svc.usd_price ?? '';
    form.currency = svc.currency;
    form.estimated_duration = svc.estimated_duration ?? '';
    form.is_featured = svc.is_featured;
    form.is_active = svc.is_active;
    showModal.value = true;
};

const submit = () => {
    if (editingId.value) {
        form.put(`/admin/services/${editingId.value}`, {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post('/admin/services', {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    }
};

const deleteTargetId = ref<number | null>(null);
const deleting = ref(false);

const promptDeleteService = (id: number) => {
    deleteTargetId.value = id;
};

const confirmDeleteService = () => {
    if (deleteTargetId.value === null) {
        return;
    }
    deleting.value = true;
    router.delete(`/admin/services/${deleteTargetId.value}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTargetId.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Service Catalog" />

        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Service Catalog</h1>
                    <p class="text-sm text-muted-foreground">Manage services, categories, and pricing structures.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" />
                    Add Service
                </button>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Service / Category</th>
                            <th class="px-4 py-3">Pricing</th>
                            <th class="px-4 py-3">Nigeria (₦) / Intl ($)</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="svc in services.data" :key="svc.id">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ svc.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ svc.category?.name }}</div>
                            </td>
                            <td class="px-4 py-3 capitalize">{{ svc.pricing_method }}</td>
                            <td class="px-4 py-3 text-xs font-mono">
                                <div>₦ {{ svc.default_price ? Number(svc.default_price).toLocaleString() : 'Custom' }}</div>
                                <div class="text-muted-foreground">$ {{ svc.usd_price ? Number(svc.usd_price).toLocaleString() : 'Custom' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="svc.is_active ? 'bg-orange-500/10 text-orange-700' : 'bg-muted text-muted-foreground'"
                                >
                                    {{ svc.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" class="text-xs font-medium hover:underline" @click="openEdit(svc)">Edit</button>
                                <button type="button" class="text-xs font-medium text-rose-600 hover:underline" @click="promptDeleteService(svc.id)">Delete</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-xl rounded-xl border bg-background p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                    <h2 class="text-lg font-bold">{{ editingId ? 'Edit Service' : 'Add Service' }}</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <label class="block text-xs font-medium mb-1">Category *</label>
                            <select v-model="form.service_category_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="">Select category...</option>
                                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Service Name *</label>
                            <input v-model="form.name" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Short Description</label>
                            <input v-model="form.short_description" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Full Description</label>
                            <textarea v-model="form.description" rows="3" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Pricing Method</label>
                                <select v-model="form.pricing_method" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="fixed">Fixed</option>
                                    <option value="hourly">Hourly</option>
                                    <option value="daily">Daily</option>
                                    <option value="quotation">Quotation</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="annual">Annual</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Nigeria Price (₦ NGN)</label>
                                <input v-model="form.default_price" type="number" step="0.01" placeholder="e.g. 150000" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">International ($ USD)</label>
                                <input v-model="form.usd_price" type="number" step="0.01" placeholder="e.g. 250" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="flex items-center gap-6 text-sm">
                            <label class="inline-flex items-center gap-2">
                                <input v-model="form.is_active" type="checkbox" />
                                Active
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input v-model="form.is_featured" type="checkbox" />
                                Featured
                            </label>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Save Service
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <ConfirmDialog
                :open="deleteTargetId !== null"
                title="Delete Service"
                description="Are you sure you want to delete this service from the catalog? This action cannot be undone."
                confirm-label="Delete"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTargetId = null; }"
                @confirm="confirmDeleteService"
            />
        </div>
    </AppLayout>
</template>
