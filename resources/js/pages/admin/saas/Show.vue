<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BellRing, CalendarPlus, FileCheck, FilePlus2, MessageCircle } from '@lucide/vue';
import { computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';

const props = defineProps<{
    subscription: {
        id: number;
        subscription_code: string;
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
        client: { id: number; name: string; email: string | null; phone: string | null; whatsapp_number: string | null };
        product: { id: number; name: string };
    };
}>();

const isExpiringSoon = (dateStr: string | null) => {
    if (!dateStr) return false;
    const diffDays = (new Date(dateStr).getTime() - Date.now()) / (1000 * 60 * 60 * 24);
    return diffDays <= 30;
};

const renewalForm = useForm({
    include_subscription: true,
    include_hosting: isExpiringSoon(props.subscription.next_billing_date) && props.subscription.billing_cycle === 'annual' && Number(props.subscription.hosting_fee) > 0,
    include_domain: isExpiringSoon(props.subscription.domain_expiry_date) && Number(props.subscription.domain_fee) > 0,
    include_ssl: isExpiringSoon(props.subscription.ssl_expiry_date) && Number(props.subscription.ssl_fee) > 0,
    include_maintenance: Number(props.subscription.maintenance_fee) > 0,
});

const whatsappUrl = computed(() => {
    const raw = props.subscription.client.whatsapp_number || props.subscription.client.phone || '';
    const digits = raw.replace(/\D+/g, '');
    if (!digits) return null;
    const text = encodeURIComponent(
        `Hello ${props.subscription.client.name}, this is an advance renewal reminder for ${props.subscription.product.name} (${props.subscription.instance_domain || props.subscription.subscription_code}). Next renewal date: ${props.subscription.next_billing_date.slice(0, 10)}.`,
    );
    return `https://wa.me/${digits}?text=${text}`;
});

const generateOnboardingQuote = () => router.post(`/admin/saas-subscriptions/${props.subscription.id}/onboarding-quotation`);
const generateOnboardingInvoice = () => router.post(`/admin/saas-subscriptions/${props.subscription.id}/onboarding-invoice`);
const sendNotice = () => router.post(`/admin/saas-subscriptions/${props.subscription.id}/send-renewal-notice`);
const advancePeriod = () => router.post(`/admin/saas-subscriptions/${props.subscription.id}/advance-period`);
const generateRenewalInvoice = () => renewalForm.post(`/admin/saas-subscriptions/${props.subscription.id}/renewal-invoice`);
</script>

<template>
    <AppLayout>
        <Head :title="subscription.subscription_code" />

        <div class="p-6 max-w-5xl space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs font-semibold text-orange-600 uppercase">
                        {{ subscription.subscription_code }} &bull; {{ subscription.billing_cycle }} &bull; {{ subscription.status.replace('_', ' ') }}
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ subscription.product.name }}</h1>
                    <Link :href="`/admin/clients/${subscription.client.id}`" class="text-sm text-muted-foreground hover:underline">
                        {{ subscription.client.name }}
                        <span v-if="subscription.instance_domain"> &bull; {{ subscription.instance_domain }}</span>
                    </Link>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted" @click="sendNotice">
                        <BellRing class="h-3.5 w-3.5 text-orange-500" />
                        Send Renewal Notice
                    </button>
                    <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-50">
                        <MessageCircle class="h-3.5 w-3.5" />
                        WhatsApp
                    </a>
                    <button type="button" class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted" @click="advancePeriod">
                        <CalendarPlus class="h-3.5 w-3.5" />
                        Advance Period
                    </button>
                </div>
            </div>

            <!-- Dates Grid -->
            <div class="grid sm:grid-cols-4 gap-4 text-sm">
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">Next Billing Date</div>
                    <div class="mt-1 font-mono font-bold">{{ subscription.next_billing_date.slice(0, 10) }}</div>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">Current Period End</div>
                    <div class="mt-1 font-mono font-bold">{{ subscription.current_period_end.slice(0, 10) }}</div>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">Domain Expiry</div>
                    <div class="mt-1 font-mono font-bold">{{ subscription.domain_expiry_date ? subscription.domain_expiry_date.slice(0, 10) : '—' }}</div>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">SSL Expiry</div>
                    <div class="mt-1 font-mono font-bold">{{ subscription.ssl_expiry_date ? subscription.ssl_expiry_date.slice(0, 10) : '—' }}</div>
                </div>
            </div>

            <div class="grid lg:grid-cols-2 gap-6">
                <!-- New Deployment / Onboarding Actions -->
                <div class="rounded-xl border bg-card p-6 space-y-4">
                    <h2 class="font-semibold">Onboarding Package (New Deployment)</h2>
                    <p class="text-xs text-muted-foreground">
                        Generates a bundled Quotation or Draft Invoice including setup/deployment, first-cycle SaaS usage, hosting, domain registration, SSL, and maintenance.
                    </p>
                    <dl class="space-y-1.5 text-sm border-y py-3 font-mono">
                        <div class="flex justify-between"><dt class="font-sans">Setup / Deployment</dt><dd>{{ subscription.currency }} {{ Number(subscription.setup_fee).toLocaleString() }}</dd></div>
                        <div class="flex justify-between"><dt class="font-sans">SaaS Usage ({{ subscription.billing_cycle }})</dt><dd>{{ subscription.currency }} {{ Number(subscription.subscription_fee).toLocaleString() }}</dd></div>
                        <div class="flex justify-between"><dt class="font-sans">Hosting</dt><dd>{{ subscription.currency }} {{ Number(subscription.hosting_fee).toLocaleString() }}</dd></div>
                        <div class="flex justify-between"><dt class="font-sans">Domain Registration</dt><dd>{{ subscription.currency }} {{ Number(subscription.domain_fee).toLocaleString() }}</dd></div>
                        <div class="flex justify-between"><dt class="font-sans">SSL Certificate</dt><dd>{{ subscription.currency }} {{ Number(subscription.ssl_fee).toLocaleString() }}</dd></div>
                        <div class="flex justify-between"><dt class="font-sans">Maintenance</dt><dd>{{ subscription.currency }} {{ Number(subscription.maintenance_fee).toLocaleString() }}</dd></div>
                    </dl>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="inline-flex items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-medium hover:bg-muted" @click="generateOnboardingQuote">
                            <FileCheck class="h-4 w-4 text-orange-500" />
                            Generate Onboarding Quote
                        </button>
                        <button type="button" class="inline-flex items-center gap-1.5 rounded-md bg-primary px-3 py-2 text-xs font-medium text-primary-foreground" @click="generateOnboardingInvoice">
                            <FilePlus2 class="h-4 w-4" />
                            Generate Onboarding Invoice
                        </button>
                    </div>
                </div>

                <!-- Selective Renewal Invoice -->
                <form class="rounded-xl border bg-card p-6 space-y-4" @submit.prevent="generateRenewalInvoice">
                    <h2 class="font-semibold">Generate Selective Renewal Invoice</h2>
                    <p class="text-xs text-muted-foreground">
                        Check only the recurring items due for this billing cycle (e.g., Termly SaaS only, or add Hosting/Domain/SSL when annually due).
                    </p>
                    <div class="space-y-2.5 text-sm">
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2"><input v-model="renewalForm.include_subscription" type="checkbox" /> SaaS Usage ({{ subscription.billing_cycle }})</span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.subscription_fee).toLocaleString() }}</span>
                        </label>
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2"><input v-model="renewalForm.include_hosting" type="checkbox" /> Managed Hosting</span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.hosting_fee).toLocaleString() }}</span>
                        </label>
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2"><input v-model="renewalForm.include_domain" type="checkbox" /> Domain Renewal</span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.domain_fee).toLocaleString() }}</span>
                        </label>
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2"><input v-model="renewalForm.include_ssl" type="checkbox" /> SSL Certificate</span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.ssl_fee).toLocaleString() }}</span>
                        </label>
                        <label class="flex items-center justify-between border rounded-md px-3 py-2">
                            <span class="inline-flex items-center gap-2"><input v-model="renewalForm.include_maintenance" type="checkbox" /> Maintenance &amp; Support</span>
                            <span class="font-mono text-xs">{{ subscription.currency }} {{ Number(subscription.maintenance_fee).toLocaleString() }}</span>
                        </label>
                    </div>
                    <button type="submit" :disabled="renewalForm.processing" class="w-full inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground">
                        <FilePlus2 class="h-4 w-4" />
                        Create Draft Renewal Invoice
                    </button>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
