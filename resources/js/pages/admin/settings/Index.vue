<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    settings: Record<string, unknown>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Company Settings', href: '/admin/settings' },
];

const form = useForm({
    company_name: String(props.settings.company_name ?? ''),
    rc_number: String(props.settings.rc_number ?? ''),
    tagline: String(props.settings.tagline ?? ''),
    email: String(props.settings.email ?? ''),
    phone: String(props.settings.phone ?? ''),
    whatsapp_number: String(props.settings.whatsapp_number ?? ''),
    address: String(props.settings.address ?? ''),
    website_url: String(props.settings.website_url ?? ''),
    default_currency: String(props.settings.default_currency ?? 'NGN'),
    default_tax_rate: String(props.settings.default_tax_rate ?? '7.50'),
    invoice_prefix: String(props.settings.invoice_prefix ?? 'YUM-INV'),
    quotation_prefix: String(props.settings.quotation_prefix ?? 'YUM-QTN'),
    quotation_validity_days: String(props.settings.quotation_validity_days ?? '30'),
    invoice_payment_terms: String(props.settings.invoice_payment_terms ?? ''),
    meta_title: String(props.settings.meta_title ?? ''),
    meta_description: String(props.settings.meta_description ?? ''),
});

const submit = () => {
    form.post('/admin/settings', { preserveScroll: true });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Company Settings" />

        <div class="p-6 max-w-4xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Company &amp; System Settings</h1>
                    <p class="text-sm text-muted-foreground">Configure corporate identity, CAC RC number, financial defaults, and SEO metadata.</p>
                </div>
                <a
                    href="/admin/settings/letterhead"
                    class="inline-flex items-center gap-2 rounded-md border px-4 py-2 text-xs font-medium hover:bg-muted"
                >
                    <Download class="h-4 w-4 text-orange-500" />
                    Download Official Letterhead PDF
                </a>
            </div>

            <form class="space-y-6 rounded-xl border bg-card p-6" @submit.prevent="submit">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Company Name</label>
                        <input v-model="form.company_name" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">CAC RC Number</label>
                        <input v-model="form.rc_number" type="text" placeholder="8042677" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Tagline</label>
                        <input v-model="form.tagline" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Email</label>
                        <input v-model="form.email" type="email" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Phone</label>
                        <input v-model="form.phone" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">WhatsApp Number</label>
                        <input v-model="form.whatsapp_number" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Address</label>
                        <input v-model="form.address" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                </div>

                <div class="border-t pt-5 grid sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Default Currency</label>
                        <select v-model="form.default_currency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                            <option value="NGN">NGN</option>
                            <option value="USD">USD</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Default Tax Rate (%)</label>
                        <input v-model="form.default_tax_rate" type="number" step="0.01" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Quotation Validity (Days)</label>
                        <input v-model="form.quotation_validity_days" type="number" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Invoice Prefix</label>
                        <input v-model="form.invoice_prefix" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Quotation Prefix</label>
                        <input v-model="form.quotation_prefix" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                </div>

                <div class="border-t pt-5 space-y-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Default SEO Title</label>
                        <input v-model="form.meta_title" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Default SEO Description</label>
                        <textarea v-model="form.meta_description" rows="2" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-5 py-2 text-sm font-medium text-primary-foreground">
                        Save Settings
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
