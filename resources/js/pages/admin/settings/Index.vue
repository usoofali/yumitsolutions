<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Copy, Download, Landmark, Pencil, Plus, Star, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface BankAccount {
    id: number;
    label: string | null;
    bank_name: string;
    account_name: string;
    account_number: string;
    account_type: string | null;
    currency: string;
    routing_number: string | null;
    wire_routing_number: string | null;
    sort_code: string | null;
    swift_code: string | null;
    bank_address: string | null;
    instructions: string | null;
    is_default: boolean;
    is_active: boolean;
}

const props = defineProps<{
    settings: Record<string, unknown>;
    bankAccounts: BankAccount[];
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
    invoice_prefix: String(props.settings.invoice_prefix ?? 'INV'),
    quotation_prefix: String(props.settings.quotation_prefix ?? 'QTN'),
    quotation_validity_days: String(props.settings.quotation_validity_days ?? '30'),
    invoice_payment_terms: String(props.settings.invoice_payment_terms ?? ''),
    meta_title: String(props.settings.meta_title ?? ''),
    meta_description: String(props.settings.meta_description ?? ''),
});

const submit = () => {
    form.post('/admin/settings', { preserveScroll: true });
};

// Bank Account Management
const showBankModal = ref(false);
const editingBankId = ref<number | null>(null);

const bankForm = useForm({
    label: '',
    bank_name: '',
    account_name: '',
    account_number: '',
    account_type: '',
    currency: 'NGN',
    routing_number: '',
    wire_routing_number: '',
    sort_code: '',
    swift_code: '',
    bank_address: '',
    instructions: '',
    is_default: false,
    is_active: true,
});

const openCreateBank = () => {
    editingBankId.value = null;
    bankForm.clearErrors();
    bankForm.reset();
    bankForm.currency = 'NGN';
    bankForm.is_default = false;
    bankForm.is_active = true;
    showBankModal.value = true;
};

const openEditBank = (acc: BankAccount) => {
    editingBankId.value = acc.id;
    bankForm.clearErrors();
    bankForm.label = acc.label ?? '';
    bankForm.bank_name = acc.bank_name;
    bankForm.account_name = acc.account_name;
    bankForm.account_number = acc.account_number;
    bankForm.account_type = acc.account_type ?? '';
    bankForm.currency = acc.currency;
    bankForm.routing_number = acc.routing_number ?? '';
    bankForm.wire_routing_number = acc.wire_routing_number ?? '';
    bankForm.sort_code = acc.sort_code ?? '';
    bankForm.swift_code = acc.swift_code ?? '';
    bankForm.bank_address = acc.bank_address ?? '';
    bankForm.instructions = acc.instructions ?? '';
    bankForm.is_default = acc.is_default;
    bankForm.is_active = acc.is_active;
    showBankModal.value = true;
};

const submitBank = () => {
    if (editingBankId.value) {
        bankForm.put(`/admin/settings/bank-accounts/${editingBankId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                showBankModal.value = false;
            },
        });
    } else {
        bankForm.post('/admin/settings/bank-accounts', {
            preserveScroll: true,
            onSuccess: () => {
                showBankModal.value = false;
            },
        });
    }
};

const deleteTarget = ref<BankAccount | null>(null);
const deleting = ref(false);

const confirmDeleteBank = () => {
    if (!deleteTarget.value) return;
    deleting.value = true;
    router.delete(`/admin/settings/bank-accounts/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
};

const formatAccountText = (acc: BankAccount) => {
    const lines = [
        `${acc.label || acc.bank_name} (${acc.currency})`,
        `Bank Name: ${acc.bank_name}`,
        `Account Name: ${acc.account_name}`,
        `Account Number: ${acc.account_number}`,
    ];
    if (acc.account_type) lines.push(`Account Type: ${acc.account_type}`);
    if (acc.routing_number) lines.push(`ACH Routing: ${acc.routing_number}`);
    if (acc.wire_routing_number) lines.push(`Wire Routing: ${acc.wire_routing_number}`);
    if (acc.sort_code) lines.push(`Sort Code: ${acc.sort_code}`);
    if (acc.swift_code) lines.push(`SWIFT / BIC: ${acc.swift_code}`);
    if (acc.bank_address) lines.push(`Bank Address: ${acc.bank_address}`);
    if (acc.instructions) lines.push(`Note: ${acc.instructions}`);
    return lines.join('\n');
};

const copyAccount = async (acc: BankAccount) => {
    try {
        await navigator.clipboard.writeText(formatAccountText(acc));
        toast.success(`Copied ${acc.bank_name} (${acc.currency}) details to clipboard.`, { duration: 3500 });
    } catch {
        toast.error('Unable to copy to clipboard.', { duration: 3500 });
    }
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Company Settings" />

        <div class="p-6 max-w-4xl space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Company &amp; System Settings</h1>
                    <p class="text-sm text-muted-foreground">Configure corporate identity, CAC RC number, financial defaults, bank accounts, and SEO metadata.</p>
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
                    <div class="sm:col-span-2">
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

            <!-- Company Bank & Payment Accounts -->
            <div class="rounded-xl border bg-card p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold flex items-center gap-2">
                            <Landmark class="h-5 w-5 text-orange-500" />
                            Bank &amp; Payment Accounts
                        </h2>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Manage all NGN and USD receiving accounts. Default accounts are automatically attached to new invoices and can be selected on any invoice or renewal notice.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md bg-primary px-3.5 py-2 text-xs font-medium text-primary-foreground self-start"
                        @click="openCreateBank"
                    >
                        <Plus class="h-4 w-4" />
                        Add Bank Account
                    </button>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div
                        v-for="acc in bankAccounts"
                        :key="acc.id"
                        class="rounded-lg border p-4 space-y-2.5 flex flex-col justify-between"
                        :class="!acc.is_active ? 'opacity-60' : ''"
                    >
                        <div class="space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-semibold text-sm">{{ acc.label || acc.bank_name }}</span>
                                        <span class="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px] font-semibold">
                                            {{ acc.currency }}
                                        </span>
                                        <span
                                            v-if="acc.is_default"
                                            class="inline-flex items-center gap-0.5 rounded-full bg-orange-500/10 px-2 py-0.5 text-[11px] font-medium text-orange-700 dark:text-orange-400"
                                        >
                                            <Star class="h-3 w-3" />
                                            Default
                                        </span>
                                    </div>
                                    <div class="text-xs text-muted-foreground">{{ acc.bank_name }}</div>
                                </div>
                            </div>

                            <dl class="text-xs space-y-1 border-t pt-2">
                                <div class="flex justify-between gap-2">
                                    <dt class="text-muted-foreground">Account Name</dt>
                                    <dd class="font-medium text-right">{{ acc.account_name }}</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-muted-foreground">Account Number</dt>
                                    <dd class="font-mono font-semibold text-right">{{ acc.account_number }}</dd>
                                </div>
                                <div v-if="acc.account_type" class="flex justify-between gap-2">
                                    <dt class="text-muted-foreground">Account Type</dt>
                                    <dd class="text-right">{{ acc.account_type }}</dd>
                                </div>
                                <div v-if="acc.routing_number" class="flex justify-between gap-2">
                                    <dt class="text-muted-foreground">ACH Routing</dt>
                                    <dd class="font-mono text-right">{{ acc.routing_number }}</dd>
                                </div>
                                <div v-if="acc.wire_routing_number" class="flex justify-between gap-2">
                                    <dt class="text-muted-foreground">Wire Routing</dt>
                                    <dd class="font-mono text-right">{{ acc.wire_routing_number }}</dd>
                                </div>
                                <div v-if="acc.swift_code" class="flex justify-between gap-2">
                                    <dt class="text-muted-foreground">SWIFT / BIC</dt>
                                    <dd class="font-mono text-right">{{ acc.swift_code }}</dd>
                                </div>
                                <div v-if="acc.sort_code" class="flex justify-between gap-2">
                                    <dt class="text-muted-foreground">Sort Code</dt>
                                    <dd class="font-mono text-right">{{ acc.sort_code }}</dd>
                                </div>
                                <div v-if="acc.bank_address" class="flex justify-between gap-2">
                                    <dt class="text-muted-foreground shrink-0">Bank Address</dt>
                                    <dd class="text-right">{{ acc.bank_address }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="flex items-center justify-between gap-2 border-t pt-2.5">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium hover:bg-muted"
                                @click="copyAccount(acc)"
                            >
                                <Copy class="h-3.5 w-3.5" />
                                Copy Details
                            </button>
                            <div class="inline-flex items-center gap-1.5">
                                <button
                                    type="button"
                                    class="inline-flex items-center rounded-md border p-1.5 hover:bg-muted"
                                    title="Edit Account"
                                    @click="openEditBank(acc)"
                                >
                                    <Pencil class="h-3.5 w-3.5" />
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex items-center rounded-md border border-rose-500/40 p-1.5 text-rose-600 hover:bg-rose-500/10"
                                    title="Delete Account"
                                    @click="deleteTarget = acc"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div v-if="!bankAccounts.length" class="md:col-span-2 text-center py-8 text-sm text-muted-foreground border rounded-lg border-dashed">
                        No bank accounts added yet. Click "Add Bank Account" to add your NGN or USD receiving accounts.
                    </div>
                </div>
            </div>
        </div>

        <!-- Add / Edit Bank Account Dialog -->
        <Dialog :open="showBankModal" @update:open="(val) => { showBankModal = val; }">
            <DialogContent class="sm:max-w-xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{ editingBankId ? 'Edit Bank Account' : 'Add Bank Account' }}</DialogTitle>
                    <DialogDescription>Configure receiving account details for invoices, renewals, and client transfers.</DialogDescription>
                </DialogHeader>
                <form class="space-y-3.5 mt-2" @submit.prevent="submitBank">
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium mb-1">Friendly Label</label>
                            <input v-model="bankForm.label" type="text" placeholder="e.g. Corporate NGN Account" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Currency *</label>
                            <select v-model="bankForm.currency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="NGN">NGN (₦)</option>
                                <option value="USD">USD ($)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Bank Name *</label>
                            <input v-model="bankForm.bank_name" type="text" required placeholder="e.g. GT Bank Plc" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Account Type</label>
                            <input v-model="bankForm.account_type" type="text" placeholder="e.g. Current, Checking" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Account Name *</label>
                            <input v-model="bankForm.account_name" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Account Number *</label>
                            <input v-model="bankForm.account_number" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm font-mono" />
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">ACH Routing Number</label>
                            <input v-model="bankForm.routing_number" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm font-mono" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Wire Routing Number</label>
                            <input v-model="bankForm.wire_routing_number" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm font-mono" />
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">SWIFT / BIC Code</label>
                            <input v-model="bankForm.swift_code" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm font-mono" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Sort Code</label>
                            <input v-model="bankForm.sort_code" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm font-mono" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Bank Address</label>
                        <input v-model="bankForm.bank_address" type="text" placeholder="e.g. 1801 Main St., Kansas City, MO 64108" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Transfer Instructions (Optional)</label>
                        <textarea v-model="bankForm.instructions" rows="2" placeholder="e.g. Please use your Invoice Number as payment narration." class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>

                    <div class="flex items-center gap-6 text-xs pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input v-model="bankForm.is_default" type="checkbox" />
                            Set as default for {{ bankForm.currency }}
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input v-model="bankForm.is_active" type="checkbox" />
                            Active
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showBankModal = false">Cancel</button>
                        <button type="submit" :disabled="bankForm.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                            {{ editingBankId ? 'Save Account' : 'Add Account' }}
                        </button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="deleteTarget !== null"
            title="Delete Bank Account"
            :description="`Are you sure you want to delete ${deleteTarget?.bank_name ?? ''} (${deleteTarget?.account_number ?? ''})? Existing invoices remain intact.`"
            confirm-label="Delete"
            :processing="deleting"
            @update:open="(val) => { if (!val) deleteTarget = null; }"
            @confirm="confirmDeleteBank"
        />
    </AppLayout>
</template>
