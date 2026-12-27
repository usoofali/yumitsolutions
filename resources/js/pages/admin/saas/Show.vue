<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    BellRing,
    CalendarPlus,
    ChevronDown,
    ChevronUp,
    FileCheck,
    FilePlus2,
    MessageCircle,
    Pencil,
    RefreshCw,
    Trash2,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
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

interface ClientOption {
    id: number;
    client_code: string;
    name: string;
}

const props = defineProps<{
    subscription: {
        id: number;
        subscription_code: string;
        client_id: number;
        saas_product_id: number;
        instance_domain: string | null;
        billing_cycle: string;
        currency: string;
        setup_fee: string;
        subscription_fee: string;
        hosting_fee: string;
        domain_fee: string;
        ssl_fee: string;
        maintenance_fee: string;
        start_date: string;
        current_period_end: string;
        next_billing_date: string;
        domain_expiry_date: string | null;
        ssl_expiry_date: string | null;
        status: string;
        notes: string | null;
        client: {
            id: number;
            name: string;
            email: string | null;
            phone: string | null;
            whatsapp_number: string | null;
        };
        product: { id: number; name: string };
    };
    clients: ClientOption[];
    products: ProductOption[];
    bankAccounts: Array<{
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
    }>;
}>();

const page = usePage();
const pageErrors = computed(() => (page.props.errors ?? {}) as Record<string, string>);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Dashboard', href: '/admin' },
    { title: 'SaaS Subscriptions', href: '/admin/saas-subscriptions' },
    { title: props.subscription.subscription_code, href: `/admin/saas-subscriptions/${props.subscription.id}` },
]);

const dateOnly = (dateStr: string | null | undefined) => (dateStr ? dateStr.slice(0, 10) : '');

const addToDate = (dateStr: string, value: number, unit: 'days' | 'weeks' | 'months' | 'years'): string => {
    if (!dateStr) return '';
    const d = new Date(`${dateStr.slice(0, 10)}T00:00:00`);
    if (Number.isNaN(d.getTime())) return '';
    if (unit === 'days') d.setDate(d.getDate() + value);
    else if (unit === 'weeks') d.setDate(d.getDate() + value * 7);
    else if (unit === 'years') d.setFullYear(d.getFullYear() + value);
    else d.setMonth(d.getMonth() + value);
    return d.toISOString().slice(0, 10);
};

const todayStr = () => new Date().toISOString().slice(0, 10);

const defaultMonthsForCycle = (cycle: string) => {
    if (cycle === 'termly') return 4;
    if (cycle === 'quarterly') return 3;
    if (cycle === 'monthly') return 1;
    return 12;
};

const daysUntil = (dateStr: string | null): number | null => {
    if (!dateStr) return null;
    const diff = new Date(`${dateStr.slice(0, 10)}T00:00:00`).getTime() - new Date(`${todayStr()}T00:00:00`).getTime();
    return Math.ceil(diff / (1000 * 60 * 60 * 24));
};

const isExpiringSoon = (dateStr: string | null) => {
    const d = daysUntil(dateStr);
    return d !== null && d <= 30;
};

const statusBadgeClass = computed(() => {
    switch (props.subscription.status) {
        case 'active':
            return 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/30';
        case 'trial':
            return 'bg-sky-500/10 text-sky-700 dark:text-sky-400 border-sky-500/30';
        case 'past_due':
            return 'bg-amber-500/10 text-amber-700 dark:text-amber-400 border-amber-500/30';
        case 'suspended':
            return 'bg-rose-500/10 text-rose-700 dark:text-rose-400 border-rose-500/30';
        default:
            return 'bg-muted text-muted-foreground border-border';
    }
});

// ---------------------------------------------------------------------------
// 1. Edit Subscription Modal
// ---------------------------------------------------------------------------
const showEditModal = ref(false);

const editForm = useForm({
    client_id: props.subscription.client_id,
    saas_product_id: props.subscription.saas_product_id,
    instance_domain: props.subscription.instance_domain ?? '',
    billing_cycle: props.subscription.billing_cycle,
    currency: props.subscription.currency,
    setup_fee: props.subscription.setup_fee,
    subscription_fee: props.subscription.subscription_fee,
    hosting_fee: props.subscription.hosting_fee,
    domain_fee: props.subscription.domain_fee,
    ssl_fee: props.subscription.ssl_fee,
    maintenance_fee: props.subscription.maintenance_fee,
    start_date: dateOnly(props.subscription.start_date),
    current_period_end: dateOnly(props.subscription.current_period_end),
    next_billing_date: dateOnly(props.subscription.next_billing_date),
    domain_expiry_date: dateOnly(props.subscription.domain_expiry_date),
    ssl_expiry_date: dateOnly(props.subscription.ssl_expiry_date),
    status: props.subscription.status,
    notes: props.subscription.notes ?? '',
});

const openEditModal = () => {
    editForm.clearErrors();
    editForm.client_id = props.subscription.client_id;
    editForm.saas_product_id = props.subscription.saas_product_id;
    editForm.instance_domain = props.subscription.instance_domain ?? '';
    editForm.billing_cycle = props.subscription.billing_cycle;
    editForm.currency = props.subscription.currency;
    editForm.setup_fee = props.subscription.setup_fee;
    editForm.subscription_fee = props.subscription.subscription_fee;
    editForm.hosting_fee = props.subscription.hosting_fee;
    editForm.domain_fee = props.subscription.domain_fee;
    editForm.ssl_fee = props.subscription.ssl_fee;
    editForm.maintenance_fee = props.subscription.maintenance_fee;
    editForm.start_date = dateOnly(props.subscription.start_date);
    editForm.current_period_end = dateOnly(props.subscription.current_period_end);
    editForm.next_billing_date = dateOnly(props.subscription.next_billing_date);
    editForm.domain_expiry_date = dateOnly(props.subscription.domain_expiry_date);
    editForm.ssl_expiry_date = dateOnly(props.subscription.ssl_expiry_date);
    editForm.status = props.subscription.status;
    editForm.notes = props.subscription.notes ?? '';
    showEditModal.value = true;
};

const loadProductDefaultsIntoEdit = () => {
    const prod = props.products.find((p) => String(p.id) === String(editForm.saas_product_id));
    if (!prod) return;
    const isUsd = editForm.currency === 'USD';
    editForm.setup_fee = (isUsd ? prod.usd_setup_fee : prod.default_setup_fee) ?? '0';
    editForm.hosting_fee = (isUsd ? prod.usd_hosting_fee : prod.default_hosting_fee) ?? '0';
    editForm.domain_fee = (isUsd ? prod.usd_domain_fee : prod.default_domain_fee) ?? '0';
    editForm.ssl_fee = (isUsd ? prod.usd_ssl_fee : prod.default_ssl_fee) ?? '0';
    editForm.maintenance_fee = (isUsd ? prod.usd_maintenance_fee : prod.default_maintenance_fee) ?? '0';

    const cycleFeeMap: Record<string, string | null> = {
        annual: isUsd ? prod.usd_annual_fee : prod.default_annual_fee,
        termly: isUsd ? prod.usd_termly_fee : prod.default_termly_fee,
        quarterly: isUsd ? prod.usd_quarterly_fee : prod.default_quarterly_fee,
        monthly: isUsd ? prod.usd_monthly_fee : prod.default_monthly_fee,
    };
    editForm.subscription_fee = cycleFeeMap[editForm.billing_cycle] ?? '0';
};

const submitEdit = () => {
    editForm.put(`/admin/saas-subscriptions/${props.subscription.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
};

// ---------------------------------------------------------------------------
// 2. Flexible Advance Period Modal
// ---------------------------------------------------------------------------
const showAdvanceModal = ref(false);

const advanceForm = useForm({
    mode: 'duration' as 'duration' | 'exact',
    duration_value: defaultMonthsForCycle(props.subscription.billing_cycle),
    duration_unit: 'months' as 'days' | 'weeks' | 'months' | 'years',
    from_today: false,
    current_period_end: addToDate(
        dateOnly(props.subscription.current_period_end),
        defaultMonthsForCycle(props.subscription.billing_cycle),
        'months',
    ),
    next_billing_date: addToDate(
        dateOnly(props.subscription.next_billing_date),
        defaultMonthsForCycle(props.subscription.billing_cycle),
        'months',
    ),
    extend_domain: false,
    domain_expiry_date: addToDate(dateOnly(props.subscription.domain_expiry_date) || todayStr(), 1, 'years'),
    extend_ssl: false,
    ssl_expiry_date: addToDate(dateOnly(props.subscription.ssl_expiry_date) || todayStr(), 1, 'years'),
    status: 'active',
});

const openAdvanceModal = () => {
    advanceForm.clearErrors();
    const months = defaultMonthsForCycle(props.subscription.billing_cycle);
    advanceForm.mode = 'duration';
    advanceForm.duration_value = months;
    advanceForm.duration_unit = 'months';
    advanceForm.from_today = false;
    advanceForm.current_period_end = addToDate(dateOnly(props.subscription.current_period_end), months, 'months');
    advanceForm.next_billing_date = addToDate(dateOnly(props.subscription.next_billing_date), months, 'months');
    advanceForm.extend_domain = false;
    advanceForm.domain_expiry_date = addToDate(dateOnly(props.subscription.domain_expiry_date) || todayStr(), 1, 'years');
    advanceForm.extend_ssl = false;
    advanceForm.ssl_expiry_date = addToDate(dateOnly(props.subscription.ssl_expiry_date) || todayStr(), 1, 'years');
    advanceForm.status = 'active';
    showAdvanceModal.value = true;
};

const previewPeriodEnd = computed(() => {
    if (advanceForm.mode === 'exact') return advanceForm.current_period_end;
    const base = advanceForm.from_today ? todayStr() : dateOnly(props.subscription.current_period_end);
    return addToDate(base, Math.max(1, Number(advanceForm.duration_value) || 1), advanceForm.duration_unit);
});

const previewNextBilling = computed(() => {
    if (advanceForm.mode === 'exact') return advanceForm.next_billing_date;
    const base = advanceForm.from_today ? todayStr() : dateOnly(props.subscription.next_billing_date);
    return addToDate(base, Math.max(1, Number(advanceForm.duration_value) || 1), advanceForm.duration_unit);
});

const submitAdvancePeriod = () => {
    advanceForm.post(`/admin/saas-subscriptions/${props.subscription.id}/advance-period`, {
        preserveScroll: true,
        onSuccess: () => {
            showAdvanceModal.value = false;
        },
    });
};

// ---------------------------------------------------------------------------
// 3. Customizable Renewal Notice Modal (Email + WhatsApp)
// ---------------------------------------------------------------------------
const showNoticeModal = ref(false);

const defaultNoticeMessage = () =>
    `Please contact us to confirm your renewal and payment for ${props.subscription.product.name} (${props.subscription.instance_domain || props.subscription.subscription_code}) to ensure uninterrupted service.`;

const defaultBankForSubscription = () => {
    const match = props.bankAccounts.find((a) => a.currency === props.subscription.currency && a.is_default)
        ?? props.bankAccounts.find((a) => a.currency === props.subscription.currency);
    return match ? match.id : '';
};

const noticeForm = useForm({
    recipient_email: props.subscription.client.email ?? '',
    subject: `Advance Renewal Notice: ${props.subscription.product.name} (${props.subscription.subscription_code})`,
    notice_reason: 'SaaS Subscription Renewal',
    custom_message: defaultNoticeMessage(),
    include_fee_breakdown: true,
    company_bank_account_id: defaultBankForSubscription() as number | string,
});

const openNoticeModal = () => {
    noticeForm.clearErrors();
    noticeForm.recipient_email = props.subscription.client.email ?? '';
    noticeForm.subject = `Advance Renewal Notice: ${props.subscription.product.name} (${props.subscription.subscription_code})`;
    noticeForm.notice_reason = 'SaaS Subscription Renewal';
    noticeForm.custom_message = defaultNoticeMessage();
    noticeForm.include_fee_breakdown = true;
    noticeForm.company_bank_account_id = defaultBankForSubscription();
    showNoticeModal.value = true;
};

const submitNotice = () => {
    noticeForm.post(`/admin/saas-subscriptions/${props.subscription.id}/send-renewal-notice`, {
        preserveScroll: true,
        onSuccess: () => {
            showNoticeModal.value = false;
        },
    });
};

const whatsappDigits = computed(() => {
    const raw = props.subscription.client.whatsapp_number || props.subscription.client.phone || '';
    return raw.replace(/\D+/g, '');
});

const buildWhatsappUrl = (customText?: string) => {
    if (!whatsappDigits.value) return null;
    const selectedBank = props.bankAccounts.find((a) => String(a.id) === String(noticeForm.company_bank_account_id));
    let bankBlock = '';
    if (selectedBank) {
        const lines = [
            `Bank Payment Details (${selectedBank.currency}):`,
            `Bank: ${selectedBank.bank_name}`,
            `Account Name: ${selectedBank.account_name}`,
            `Account Number: ${selectedBank.account_number}`,
        ];
        if (selectedBank.account_type) lines.push(`Account Type: ${selectedBank.account_type}`);
        if (selectedBank.routing_number) lines.push(`ACH Routing: ${selectedBank.routing_number}`);
        if (selectedBank.wire_routing_number) lines.push(`Wire Routing: ${selectedBank.wire_routing_number}`);
        if (selectedBank.bank_address) lines.push(`Bank Address: ${selectedBank.bank_address}`);
        bankBlock = `\n\n${lines.join('\n')}`;
    }
    const text =
        customText ||
        `Hello ${props.subscription.client.name}, this is an advance renewal reminder (${noticeForm.notice_reason}) for ${props.subscription.product.name} (${props.subscription.instance_domain || props.subscription.subscription_code}). Next renewal date: ${dateOnly(props.subscription.next_billing_date)}.\n\n${noticeForm.custom_message}${bankBlock}`;
    return `https://wa.me/${whatsappDigits.value}?text=${encodeURIComponent(text)}`;
};

const modalWhatsappUrl = computed(() => buildWhatsappUrl());

// ---------------------------------------------------------------------------
// 4. Delete Subscription Confirmation
// ---------------------------------------------------------------------------
const showDeleteDialog = ref(false);
const deleting = ref(false);

const confirmDelete = () => {
    deleting.value = true;
    router.delete(`/admin/saas-subscriptions/${props.subscription.id}`, {
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
        },
    });
};

// ---------------------------------------------------------------------------
// 5. Onboarding Package (Configurable)
// ---------------------------------------------------------------------------
const showOnboardingOptions = ref(false);

const onboardingForm = useForm({
    include_setup: Number(props.subscription.setup_fee) > 0,
    include_subscription: Number(props.subscription.subscription_fee) > 0,
    include_hosting: Number(props.subscription.hosting_fee) > 0,
    include_domain: Number(props.subscription.domain_fee) > 0,
    include_ssl: Number(props.subscription.ssl_fee) > 0,
    include_maintenance: Number(props.subscription.maintenance_fee) > 0,
    valid_until: addToDate(todayStr(), 30, 'days'),
    due_date: addToDate(todayStr(), 14, 'days'),
    tax_rate: '0',
    payment_terms: '100% due before production deployment.',
});

const onboardingSubtotal = computed(() => {
    let sum = 0;
    if (onboardingForm.include_setup) sum += Number(props.subscription.setup_fee) || 0;
    if (onboardingForm.include_subscription) sum += Number(props.subscription.subscription_fee) || 0;
    if (onboardingForm.include_hosting) sum += Number(props.subscription.hosting_fee) || 0;
    if (onboardingForm.include_domain) sum += Number(props.subscription.domain_fee) || 0;
    if (onboardingForm.include_ssl) sum += Number(props.subscription.ssl_fee) || 0;
    if (onboardingForm.include_maintenance) sum += Number(props.subscription.maintenance_fee) || 0;
    return sum;
});

const onboardingTotal = computed(() => {
    const rate = Number(onboardingForm.tax_rate) || 0;
    return onboardingSubtotal.value * (1 + rate / 100);
});

const generateOnboardingQuote = () => {
    onboardingForm.post(`/admin/saas-subscriptions/${props.subscription.id}/onboarding-quotation`);
};

const generateOnboardingInvoice = () => {
    onboardingForm.post(`/admin/saas-subscriptions/${props.subscription.id}/onboarding-invoice`);
};

// ---------------------------------------------------------------------------
// 6. Selective Renewal Invoice (Configurable + Fee Overrides)
// ---------------------------------------------------------------------------
const showRenewalOptions = ref(false);

const renewalForm = useForm({
    include_subscription: true,
    include_hosting:
        isExpiringSoon(props.subscription.next_billing_date) &&
        props.subscription.billing_cycle === 'annual' &&
        Number(props.subscription.hosting_fee) > 0,
    include_domain: isExpiringSoon(props.subscription.domain_expiry_date) && Number(props.subscription.domain_fee) > 0,
    include_ssl: isExpiringSoon(props.subscription.ssl_expiry_date) && Number(props.subscription.ssl_fee) > 0,
    include_maintenance: Number(props.subscription.maintenance_fee) > 0,
    due_date: addToDate(todayStr(), 14, 'days'),
    tax_rate: '0',
    description: `SaaS Renewal — ${props.subscription.product.name} (${props.subscription.subscription_code})`,
    fee_overrides: {
        subscription: props.subscription.subscription_fee,
        hosting: props.subscription.hosting_fee,
        domain: props.subscription.domain_fee,
        ssl: props.subscription.ssl_fee,
        maintenance: props.subscription.maintenance_fee,
    },
});

watch(
    () => props.subscription,
    (sub) => {
        renewalForm.fee_overrides.subscription = sub.subscription_fee;
        renewalForm.fee_overrides.hosting = sub.hosting_fee;
        renewalForm.fee_overrides.domain = sub.domain_fee;
        renewalForm.fee_overrides.ssl = sub.ssl_fee;
        renewalForm.fee_overrides.maintenance = sub.maintenance_fee;
    },
    { deep: true },
);

const renewalSubtotal = computed(() => {
    let sum = 0;
    if (renewalForm.include_subscription) sum += Number(renewalForm.fee_overrides.subscription) || 0;
    if (renewalForm.include_hosting) sum += Number(renewalForm.fee_overrides.hosting) || 0;
    if (renewalForm.include_domain) sum += Number(renewalForm.fee_overrides.domain) || 0;
    if (renewalForm.include_ssl) sum += Number(renewalForm.fee_overrides.ssl) || 0;
    if (renewalForm.include_maintenance) sum += Number(renewalForm.fee_overrides.maintenance) || 0;
    return sum;
});

const renewalTotal = computed(() => {
    const rate = Number(renewalForm.tax_rate) || 0;
    return renewalSubtotal.value * (1 + rate / 100);
});

const generateRenewalInvoice = () => {
    renewalForm.post(`/admin/saas-subscriptions/${props.subscription.id}/renewal-invoice`);
};

const noticeReasonPresets = [
    'SaaS Subscription Renewal',
    'Domain & SSL Expiry',
    'Overdue Renewal Reminder',
    'Annual Infrastructure Renewal',
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="subscription.subscription_code" />

        <div class="p-6 max-w-5xl space-y-6">
            <!-- Header -->
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-semibold text-orange-600 uppercase">
                            {{ subscription.subscription_code }}
                        </span>
                        <span class="text-xs text-muted-foreground">&bull;</span>
                        <span class="text-xs font-medium capitalize text-muted-foreground">
                            {{ subscription.billing_cycle }} ({{ subscription.currency }})
                        </span>
                        <span
                            class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium capitalize"
                            :class="statusBadgeClass"
                        >
                            {{ subscription.status.replace('_', ' ') }}
                        </span>
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ subscription.product.name }}</h1>
                    <Link :href="`/admin/clients/${subscription.client.id}`" class="text-sm text-muted-foreground hover:underline">
                        {{ subscription.client.name }}
                        <span v-if="subscription.instance_domain"> &bull; {{ subscription.instance_domain }}</span>
                    </Link>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                        @click="openEditModal"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                        Edit
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                        @click="openNoticeModal"
                    >
                        <BellRing class="h-3.5 w-3.5 text-orange-500" />
                        Send Renewal Notice
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                        @click="openAdvanceModal"
                    >
                        <CalendarPlus class="h-3.5 w-3.5" />
                        Advance Period
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md border border-rose-500/40 px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-500/10"
                        @click="showDeleteDialog = true"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        Delete
                    </button>
                </div>
            </div>

            <!-- Billing / General Error Banner -->
            <div
                v-if="pageErrors.billing"
                class="rounded-lg border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-400"
            >
                {{ pageErrors.billing }}
            </div>

            <!-- Dates Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-sm">
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">Start Date</div>
                    <div class="mt-1 font-mono font-semibold">{{ dateOnly(subscription.start_date) }}</div>
                </div>
                <div
                    class="rounded-xl border bg-card p-4"
                    :class="isExpiringSoon(subscription.next_billing_date) ? 'border-amber-500/50' : ''"
                >
                    <div class="text-xs text-muted-foreground">Next Billing Date</div>
                    <div class="mt-1 font-mono font-bold">{{ dateOnly(subscription.next_billing_date) }}</div>
                    <div
                        v-if="daysUntil(subscription.next_billing_date) !== null && (daysUntil(subscription.next_billing_date) ?? 99) <= 30"
                        class="mt-0.5 text-[11px] font-medium"
                        :class="(daysUntil(subscription.next_billing_date) ?? 0) < 0 ? 'text-rose-600' : 'text-amber-600'"
                    >
                        {{
                            (daysUntil(subscription.next_billing_date) ?? 0) < 0
                                ? `${Math.abs(daysUntil(subscription.next_billing_date) ?? 0)}d overdue`
                                : `In ${daysUntil(subscription.next_billing_date)}d`
                        }}
                    </div>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">Current Period End</div>
                    <div class="mt-1 font-mono font-bold">{{ dateOnly(subscription.current_period_end) }}</div>
                </div>
                <div
                    class="rounded-xl border bg-card p-4"
                    :class="isExpiringSoon(subscription.domain_expiry_date) ? 'border-amber-500/50' : ''"
                >
                    <div class="text-xs text-muted-foreground">Domain Expiry</div>
                    <div class="mt-1 font-mono font-bold">{{ subscription.domain_expiry_date ? dateOnly(subscription.domain_expiry_date) : '—' }}</div>
                </div>
                <div
                    class="rounded-xl border bg-card p-4"
                    :class="isExpiringSoon(subscription.ssl_expiry_date) ? 'border-amber-500/50' : ''"
                >
                    <div class="text-xs text-muted-foreground">SSL Expiry</div>
                    <div class="mt-1 font-mono font-bold">{{ subscription.ssl_expiry_date ? dateOnly(subscription.ssl_expiry_date) : '—' }}</div>
                </div>
            </div>

            <!-- Notes -->
            <div v-if="subscription.notes" class="rounded-xl border bg-card p-4 flex items-start justify-between gap-4">
                <div class="space-y-1">
                    <div class="text-xs font-semibold uppercase text-muted-foreground">Notes</div>
                    <p class="text-sm whitespace-pre-line">{{ subscription.notes }}</p>
                </div>
                <button type="button" class="text-xs text-muted-foreground hover:underline shrink-0" @click="openEditModal">
                    Edit
                </button>
            </div>

            <!-- Billing Cards -->
            <div class="grid lg:grid-cols-2 gap-6">
                <!-- Onboarding Package -->
                <div class="rounded-xl border bg-card p-6 space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-semibold">Onboarding Package (New Deployment)</h2>
                            <p class="text-xs text-muted-foreground mt-0.5">
                                Select items to include in a bundled Quotation or Draft Invoice.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground shrink-0"
                            @click="showOnboardingOptions = !showOnboardingOptions"
                        >
                            Options
                            <ChevronUp v-if="showOnboardingOptions" class="h-3.5 w-3.5" />
                            <ChevronDown v-else class="h-3.5 w-3.5" />
                        </button>
                    </div>

                    <div class="space-y-2 text-sm">
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2">
                                <input v-model="onboardingForm.include_setup" type="checkbox" />
                                Setup / Deployment
                            </span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.setup_fee).toLocaleString() }}</span>
                        </label>
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2">
                                <input v-model="onboardingForm.include_subscription" type="checkbox" />
                                SaaS Usage ({{ subscription.billing_cycle }})
                            </span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.subscription_fee).toLocaleString() }}</span>
                        </label>
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2">
                                <input v-model="onboardingForm.include_hosting" type="checkbox" />
                                Hosting
                            </span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.hosting_fee).toLocaleString() }}</span>
                        </label>
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2">
                                <input v-model="onboardingForm.include_domain" type="checkbox" />
                                Domain Registration
                            </span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.domain_fee).toLocaleString() }}</span>
                        </label>
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2">
                                <input v-model="onboardingForm.include_ssl" type="checkbox" />
                                SSL Certificate
                            </span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.ssl_fee).toLocaleString() }}</span>
                        </label>
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2">
                                <input v-model="onboardingForm.include_maintenance" type="checkbox" />
                                Maintenance
                            </span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.maintenance_fee).toLocaleString() }}</span>
                        </label>
                    </div>

                    <div v-if="showOnboardingOptions" class="rounded-lg border bg-muted/30 p-3 space-y-2.5 text-xs">
                        <div class="grid sm:grid-cols-3 gap-2">
                            <div>
                                <label class="block font-medium mb-1">Quote Valid Until</label>
                                <input v-model="onboardingForm.valid_until" type="date" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block font-medium mb-1">Invoice Due Date</label>
                                <input v-model="onboardingForm.due_date" type="date" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block font-medium mb-1">Tax Rate (%)</label>
                                <input v-model="onboardingForm.tax_rate" type="number" min="0" max="100" step="0.1" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                        </div>
                        <div>
                            <label class="block font-medium mb-1">Payment Terms (Quotation)</label>
                            <input v-model="onboardingForm.payment_terms" type="text" class="w-full rounded border bg-background px-2 py-1.5" />
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs border-t pt-3">
                        <span class="text-muted-foreground">Estimated Total</span>
                        <span class="font-mono font-bold text-sm">
                            {{ subscription.currency }} {{ onboardingTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                        </span>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            :disabled="onboardingForm.processing"
                            class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted"
                            @click="generateOnboardingQuote"
                        >
                            <FileCheck class="h-4 w-4 text-orange-500" />
                            Generate Onboarding Quote
                        </button>
                        <button
                            type="button"
                            :disabled="onboardingForm.processing"
                            class="inline-flex items-center gap-1.5 rounded-md bg-primary px-3 py-2 text-xs font-medium text-primary-foreground"
                            @click="generateOnboardingInvoice"
                        >
                            <FilePlus2 class="h-4 w-4" />
                            Generate Onboarding Invoice
                        </button>
                    </div>
                </div>

                <!-- Selective Renewal Invoice -->
                <form class="rounded-xl border bg-card p-6 space-y-4" @submit.prevent="generateRenewalInvoice">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-semibold">Generate Selective Renewal Invoice</h2>
                            <p class="text-xs text-muted-foreground mt-0.5">
                                Check recurring items due and optionally override amounts for this invoice.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground shrink-0"
                            @click="showRenewalOptions = !showRenewalOptions"
                        >
                            Options
                            <ChevronUp v-if="showRenewalOptions" class="h-3.5 w-3.5" />
                            <ChevronDown v-else class="h-3.5 w-3.5" />
                        </button>
                    </div>

                    <div class="space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-2 border rounded-md px-3 py-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input v-model="renewalForm.include_subscription" type="checkbox" />
                                <span>SaaS Usage ({{ subscription.billing_cycle }})</span>
                            </label>
                            <input
                                v-model="renewalForm.fee_overrides.subscription"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-28 rounded border bg-background px-2 py-1 text-right font-mono text-xs"
                                aria-label="SaaS Usage Amount"
                            />
                        </div>
                        <div class="flex items-center justify-between gap-2 border rounded-md px-3 py-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input v-model="renewalForm.include_hosting" type="checkbox" />
                                <span>Managed Hosting</span>
                            </label>
                            <input
                                v-model="renewalForm.fee_overrides.hosting"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-28 rounded border bg-background px-2 py-1 text-right font-mono text-xs"
                                aria-label="Managed Hosting Amount"
                            />
                        </div>
                        <div class="flex items-center justify-between gap-2 border rounded-md px-3 py-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input v-model="renewalForm.include_domain" type="checkbox" />
                                <span>Domain Renewal</span>
                            </label>
                            <input
                                v-model="renewalForm.fee_overrides.domain"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-28 rounded border bg-background px-2 py-1 text-right font-mono text-xs"
                                aria-label="Domain Renewal Amount"
                            />
                        </div>
                        <div class="flex items-center justify-between gap-2 border rounded-md px-3 py-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input v-model="renewalForm.include_ssl" type="checkbox" />
                                <span>SSL Certificate</span>
                            </label>
                            <input
                                v-model="renewalForm.fee_overrides.ssl"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-28 rounded border bg-background px-2 py-1 text-right font-mono text-xs"
                                aria-label="SSL Certificate Amount"
                            />
                        </div>
                        <div class="flex items-center justify-between gap-2 border rounded-md px-3 py-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input v-model="renewalForm.include_maintenance" type="checkbox" />
                                <span>Maintenance &amp; Support</span>
                            </label>
                            <input
                                v-model="renewalForm.fee_overrides.maintenance"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-28 rounded border bg-background px-2 py-1 text-right font-mono text-xs"
                                aria-label="Maintenance Amount"
                            />
                        </div>
                    </div>

                    <div v-if="showRenewalOptions" class="rounded-lg border bg-muted/30 p-3 space-y-2.5 text-xs">
                        <div class="grid sm:grid-cols-2 gap-2">
                            <div>
                                <label class="block font-medium mb-1">Due Date</label>
                                <input v-model="renewalForm.due_date" type="date" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block font-medium mb-1">Tax Rate (%)</label>
                                <input v-model="renewalForm.tax_rate" type="number" min="0" max="100" step="0.1" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                        </div>
                        <div>
                            <label class="block font-medium mb-1">Invoice Description</label>
                            <input v-model="renewalForm.description" type="text" class="w-full rounded border bg-background px-2 py-1.5" />
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs border-t pt-3">
                        <span class="text-muted-foreground">Estimated Renewal Total</span>
                        <span class="font-mono font-bold text-sm">
                            {{ subscription.currency }} {{ renewalTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                        </span>
                    </div>

                    <button
                        type="submit"
                        :disabled="renewalForm.processing"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground"
                    >
                        <FilePlus2 class="h-4 w-4" />
                        Create Draft Renewal Invoice
                    </button>
                </form>
            </div>
        </div>

        <!-- Edit Subscription Dialog -->
        <Dialog :open="showEditModal" @update:open="(val) => { showEditModal = val; }">
            <DialogContent class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Edit Subscription — {{ subscription.subscription_code }}</DialogTitle>
                    <DialogDescription>
                        Update client, product, billing cycle, fees, dates, status, or notes.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4 mt-2" @submit.prevent="submitEdit">
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Client *</label>
                            <select v-model="editForm.client_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.client_code }} — {{ c.name }}</option>
                            </select>
                            <p v-if="editForm.errors.client_id" class="text-xs text-rose-600 mt-1">{{ editForm.errors.client_id }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">SaaS Product *</label>
                            <select v-model="editForm.saas_product_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option>
                            </select>
                            <p v-if="editForm.errors.saas_product_id" class="text-xs text-rose-600 mt-1">{{ editForm.errors.saas_product_id }}</p>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-4 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium mb-1">Instance Domain</label>
                            <input v-model="editForm.instance_domain" type="text" placeholder="portal.school.edu.ng" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Billing Cycle</label>
                            <select v-model="editForm.billing_cycle" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="annual">Annual (12 mo)</option>
                                <option value="termly">Termly (4 mo)</option>
                                <option value="quarterly">Quarterly (3 mo)</option>
                                <option value="monthly">Monthly (1 mo)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Status</label>
                            <select v-model="editForm.status" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="trial">Trial</option>
                                <option value="active">Active</option>
                                <option value="past_due">Past Due</option>
                                <option value="suspended">Suspended</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>

                    <div class="border-t pt-3 space-y-2">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <h3 class="text-xs font-semibold uppercase text-muted-foreground">Fees</h3>
                                <select v-model="editForm.currency" class="rounded border bg-background px-2 py-0.5 text-xs">
                                    <option value="NGN">NGN (₦)</option>
                                    <option value="USD">USD ($)</option>
                                </select>
                            </div>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 text-xs font-medium text-orange-600 hover:underline"
                                @click="loadProductDefaultsIntoEdit"
                            >
                                <RefreshCw class="h-3 w-3" />
                                Load Product Defaults
                            </button>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <label class="block mb-1">Setup Fee</label>
                                <input v-model="editForm.setup_fee" type="number" step="0.01" min="0" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block mb-1">SaaS Usage Fee</label>
                                <input v-model="editForm.subscription_fee" type="number" step="0.01" min="0" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block mb-1">Hosting Fee</label>
                                <input v-model="editForm.hosting_fee" type="number" step="0.01" min="0" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block mb-1">Domain Fee</label>
                                <input v-model="editForm.domain_fee" type="number" step="0.01" min="0" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block mb-1">SSL Fee</label>
                                <input v-model="editForm.ssl_fee" type="number" step="0.01" min="0" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block mb-1">Maintenance Fee</label>
                                <input v-model="editForm.maintenance_fee" type="number" step="0.01" min="0" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                        </div>
                    </div>

                    <div class="border-t pt-3 space-y-2">
                        <h3 class="text-xs font-semibold uppercase text-muted-foreground">Dates &amp; Expiries</h3>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <label class="block mb-1">Start Date *</label>
                                <input v-model="editForm.start_date" type="date" required class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block mb-1">Period End *</label>
                                <input v-model="editForm.current_period_end" type="date" required class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block mb-1">Next Billing Date *</label>
                                <input v-model="editForm.next_billing_date" type="date" required class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block mb-1">Domain Expiry</label>
                                <input v-model="editForm.domain_expiry_date" type="date" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                            <div>
                                <label class="block mb-1">SSL Expiry</label>
                                <input v-model="editForm.ssl_expiry_date" type="date" class="w-full rounded border bg-background px-2 py-1.5" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Notes</label>
                        <textarea v-model="editForm.notes" rows="3" placeholder="Deployment notes, custom terms, server details..." class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showEditModal = false">
                            Cancel
                        </button>
                        <button type="submit" :disabled="editForm.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                            Save Changes
                        </button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Flexible Advance Period Dialog -->
        <Dialog :open="showAdvanceModal" @update:open="(val) => { showAdvanceModal = val; }">
            <DialogContent class="sm:max-w-lg max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Advance Billing Period</DialogTitle>
                    <DialogDescription>
                        Extend by a custom duration or set exact period end and next billing dates.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4 mt-2" @submit.prevent="submitAdvancePeriod">
                    <div class="grid grid-cols-2 gap-2 rounded-lg bg-muted p-1 text-xs font-medium">
                        <button
                            type="button"
                            class="rounded-md py-1.5 transition"
                            :class="advanceForm.mode === 'duration' ? 'bg-background shadow-sm' : 'text-muted-foreground'"
                            @click="advanceForm.mode = 'duration'"
                        >
                            Advance by Duration
                        </button>
                        <button
                            type="button"
                            class="rounded-md py-1.5 transition"
                            :class="advanceForm.mode === 'exact' ? 'bg-background shadow-sm' : 'text-muted-foreground'"
                            @click="advanceForm.mode = 'exact'"
                        >
                            Set Exact Dates
                        </button>
                    </div>

                    <div v-if="advanceForm.mode === 'duration'" class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Duration *</label>
                                <input
                                    v-model.number="advanceForm.duration_value"
                                    type="number"
                                    min="1"
                                    max="120"
                                    required
                                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Unit *</label>
                                <select v-model="advanceForm.duration_unit" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="days">Days</option>
                                    <option value="weeks">Weeks</option>
                                    <option value="months">Months</option>
                                    <option value="years">Years</option>
                                </select>
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs text-muted-foreground cursor-pointer">
                            <input v-model="advanceForm.from_today" type="checkbox" />
                            Calculate from today ({{ todayStr() }}) instead of current period dates
                        </label>
                    </div>

                    <div v-else class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">New Period End *</label>
                            <input v-model="advanceForm.current_period_end" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">New Next Billing Date *</label>
                            <input v-model="advanceForm.next_billing_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div class="rounded-lg border bg-muted/40 p-3 text-xs space-y-1.5">
                        <div class="font-semibold text-muted-foreground uppercase">Preview</div>
                        <div class="flex justify-between font-mono">
                            <span class="font-sans text-muted-foreground">Period End:</span>
                            <span>{{ dateOnly(subscription.current_period_end) }} &rarr; <strong>{{ previewPeriodEnd }}</strong></span>
                        </div>
                        <div class="flex justify-between font-mono">
                            <span class="font-sans text-muted-foreground">Next Billing:</span>
                            <span>{{ dateOnly(subscription.next_billing_date) }} &rarr; <strong>{{ previewNextBilling }}</strong></span>
                        </div>
                    </div>

                    <div class="space-y-2.5 border-t pt-3 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input v-model="advanceForm.extend_domain" type="checkbox" />
                                Also update Domain Expiry
                            </label>
                            <input
                                v-if="advanceForm.extend_domain"
                                v-model="advanceForm.domain_expiry_date"
                                type="date"
                                class="rounded border bg-background px-2 py-1"
                            />
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input v-model="advanceForm.extend_ssl" type="checkbox" />
                                Also update SSL Expiry
                            </label>
                            <input
                                v-if="advanceForm.extend_ssl"
                                v-model="advanceForm.ssl_expiry_date"
                                type="date"
                                class="rounded border bg-background px-2 py-1"
                            />
                        </div>
                        <div>
                            <label class="block font-medium mb-1">Subscription Status</label>
                            <select v-model="advanceForm.status" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="active">Active</option>
                                <option value="trial">Trial</option>
                                <option value="past_due">Past Due</option>
                                <option value="suspended">Suspended</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showAdvanceModal = false">
                            Cancel
                        </button>
                        <button type="submit" :disabled="advanceForm.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                            Apply Period Update
                        </button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Customizable Renewal Notice Dialog -->
        <Dialog :open="showNoticeModal" @update:open="(val) => { showNoticeModal = val; }">
            <DialogContent class="sm:max-w-xl max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Send Renewal Notice</DialogTitle>
                    <DialogDescription>
                        Customize the recipient, subject, reason, and message before sending by email or WhatsApp.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4 mt-2" @submit.prevent="submitNotice">
                    <div>
                        <label class="block text-xs font-medium mb-1">Recipient Email *</label>
                        <input
                            v-model="noticeForm.recipient_email"
                            type="email"
                            required
                            placeholder="bursar@school.edu.ng"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />
                        <p v-if="noticeForm.errors.recipient_email" class="text-xs text-rose-600 mt-1">{{ noticeForm.errors.recipient_email }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Email Subject *</label>
                        <input v-model="noticeForm.subject" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Notice Reason / Focus</label>
                        <input v-model="noticeForm.notice_reason" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                            <button
                                v-for="preset in noticeReasonPresets"
                                :key="preset"
                                type="button"
                                class="rounded-full border px-2 py-0.5 text-[11px] hover:bg-muted"
                                @click="noticeForm.notice_reason = preset"
                            >
                                {{ preset }}
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Message Body</label>
                        <textarea
                            v-model="noticeForm.custom_message"
                            rows="4"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Attach Bank Account (Optional)</label>
                        <select v-model="noticeForm.company_bank_account_id" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                            <option value="">Do not attach bank account details</option>
                            <option v-for="acc in bankAccounts" :key="acc.id" :value="acc.id">
                                [{{ acc.currency }}] {{ acc.label || acc.bank_name }} — {{ acc.account_number }} ({{ acc.account_name }}){{ acc.is_default ? ' ★ Default' : '' }}
                            </option>
                        </select>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                        <input v-model="noticeForm.include_fee_breakdown" type="checkbox" />
                        Include recurring fee breakdown &amp; estimated total in email
                    </label>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t">
                        <a
                            v-if="modalWhatsappUrl"
                            :href="modalWhatsappUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 rounded-md border border-emerald-500/40 px-3 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-50 dark:text-emerald-400"
                        >
                            <MessageCircle class="h-3.5 w-3.5" />
                            Open in WhatsApp
                        </a>
                        <div class="flex gap-2 ml-auto">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showNoticeModal = false">
                                Cancel
                            </button>
                            <button type="submit" :disabled="noticeForm.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                Send Email Notice
                            </button>
                        </div>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete Subscription Confirmation -->
        <ConfirmDialog
            :open="showDeleteDialog"
            title="Delete SaaS Subscription"
            :description="`Are you sure you want to delete ${subscription.subscription_code} (${subscription.product.name})? Existing invoices and quotations for this client will remain intact.`"
            confirm-label="Delete"
            :processing="deleting"
            @update:open="(val) => { showDeleteDialog = val; }"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
