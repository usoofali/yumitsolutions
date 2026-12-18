<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2, Clock, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { ServiceCategoryItem, ServiceItem, VisitorCurrency } from '@/types';

defineProps<{
    categories: ServiceCategoryItem[];
    maintenancePackages: Array<{
        id: number;
        name: string;
        slug: string;
        description: string | null;
        features: string[] | null;
        default_monthly_price: string;
        default_annual_price: string;
        currency: string;
        sla_response_hours: number;
    }>;
}>();

const page = usePage();
const visitorCurrency = computed(
    () => (page.props.visitorCurrency as VisitorCurrency | undefined) ?? { code: 'NGN', symbol: '₦', isNigeria: true, country: 'NG' },
);

const switchCurrency = (code: 'NGN' | 'USD') => {
    router.post('/currency', { currency: code }, { preserveScroll: true });
};

const formatServicePrice = (svc: ServiceItem) => {
    const raw = visitorCurrency.value.code === 'USD' ? svc.usd_price : svc.default_price;
    if (!raw) return 'Custom Quotation';
    return `${visitorCurrency.value.symbol}${Number(raw).toLocaleString()}`;
};
</script>

<template>
    <PublicLayout
        title="Pricing"
        description="Transparent pricing for software engineering, website development, maintenance care plans, cybersecurity, and IT training."
    >
        <section class="bg-slate-950 text-white py-16 lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-orange-400 mb-3">
                        Service Pricing
                    </p>
                    <h1 class="text-4xl sm:text-5xl font-bold tracking-tight max-w-3xl">
                        Transparent Pricing for Every Engagement
                    </h1>
                    <p class="mt-4 text-slate-300 max-w-2xl">
                        Showing pricing in
                        <strong class="text-white">{{ visitorCurrency.code }} ({{ visitorCurrency.symbol }})</strong>
                        {{ visitorCurrency.isNigeria ? 'for Nigeria' : 'for International Clients' }}.
                        Custom enterprise engagements are quoted based on defined scope.
                    </p>
                </div>

                <div class="inline-flex items-center rounded-lg border border-slate-700 bg-slate-900 p-1 text-xs shrink-0">
                    <button
                        type="button"
                        class="rounded-md px-3.5 py-2 font-semibold transition-colors"
                        :class="visitorCurrency.code === 'NGN' ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white'"
                        @click="switchCurrency('NGN')"
                    >
                        Nigeria (₦ NGN)
                    </button>
                    <button
                        type="button"
                        class="rounded-md px-3.5 py-2 font-semibold transition-colors"
                        :class="visitorCurrency.code === 'USD' ? 'bg-orange-500 text-white' : 'text-slate-300 hover:text-white'"
                        @click="switchCurrency('USD')"
                    >
                        International ($ USD)
                    </button>
                </div>
            </div>
        </section>

        <!-- Service Catalog Pricing -->
        <section class="py-16 bg-slate-50">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-10">
                <div
                    v-for="category in categories"
                    :key="category.id"
                    class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-xs"
                >
                    <div class="bg-slate-900 text-white px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-bold">{{ category.name }}</h2>
                            <p class="text-xs text-slate-300">{{ category.description }}</p>
                        </div>
                        <span class="text-xs font-semibold text-orange-400">
                            {{ (category.services ?? []).length }} Service(s)
                        </span>
                    </div>

                    <div class="divide-y divide-slate-100">
                        <div
                            v-for="svc in category.services ?? []"
                            :key="svc.id"
                            class="p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-slate-50/70 transition-colors"
                        >
                            <div class="max-w-2xl">
                                <div class="flex items-center gap-2.5">
                                    <Link :href="`/services/${svc.slug}`" class="text-base font-bold text-slate-900 hover:text-orange-600">
                                        {{ svc.name }}
                                    </Link>
                                    <span class="rounded-full bg-orange-100 px-2.5 py-0.5 text-[11px] font-semibold text-orange-800 capitalize">
                                        {{ svc.pricing_method }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-slate-600">{{ svc.short_description }}</p>
                                <div v-if="svc.estimated_duration" class="mt-2 inline-flex items-center gap-1.5 text-xs text-slate-500">
                                    <Clock class="h-3.5 w-3.5 text-orange-500" />
                                    Estimated Delivery: {{ svc.estimated_duration }}
                                </div>
                            </div>

                            <div class="flex items-center justify-between md:justify-end gap-5 shrink-0">
                                <div class="text-left md:text-right">
                                    <div class="text-xs text-slate-500 uppercase tracking-wider">Starting / Rate</div>
                                    <div class="text-xl font-bold font-mono text-slate-900">
                                        {{ formatServicePrice(svc) }}
                                    </div>
                                </div>
                                <Link
                                    :href="`/contact?type=quotation&service=${svc.id}`"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white hover:bg-orange-600 transition-colors"
                                >
                                    Request Quote
                                    <ArrowRight class="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Maintenance Care Plans -->
        <section v-if="maintenancePackages.length" class="py-16 bg-white border-t border-slate-200">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <div class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-orange-600 mb-2">
                        <ShieldCheck class="h-4 w-4" />
                        Ongoing Support Plans
                    </div>
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">
                        Software Maintenance &amp; Care Packages
                    </h2>
                    <p class="mt-3 text-sm text-slate-600">
                        Structured retainers to keep your applications secure, backed up, monitored, and continuously improved.
                    </p>
                </div>

                <div class="grid md:grid-cols-3 gap-6">
                    <div
                        v-for="pkg in maintenancePackages"
                        :key="pkg.id"
                        class="rounded-2xl border border-slate-200 bg-slate-50/60 p-7 flex flex-col justify-between"
                    >
                        <div>
                            <h3 class="text-xl font-bold text-slate-900">{{ pkg.name }}</h3>
                            <p class="mt-2 text-sm text-slate-600">{{ pkg.description }}</p>
                            <div class="mt-5 pb-5 border-b border-slate-200">
                                <div v-if="visitorCurrency.code === 'NGN'" class="text-2xl font-bold font-mono text-slate-900">
                                    ₦{{ Number(pkg.default_monthly_price).toLocaleString() }}
                                    <span class="text-xs font-sans font-normal text-slate-500">/ month</span>
                                </div>
                                <div v-else class="text-xl font-bold text-slate-900">
                                    Custom USD Retainer
                                </div>
                                <div class="mt-1 text-xs font-medium text-orange-600">
                                    {{ pkg.sla_response_hours }}-hour SLA response target
                                </div>
                            </div>
                            <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
                                <li v-for="feat in pkg.features ?? []" :key="feat" class="flex items-start gap-2">
                                    <CheckCircle2 class="h-4 w-4 text-orange-500 shrink-0 mt-0.5" />
                                    <span>{{ feat }}</span>
                                </li>
                            </ul>
                        </div>

                        <Link
                            href="/contact?type=service"
                            class="mt-8 w-full inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-3 text-sm font-semibold text-white hover:bg-orange-600 transition-colors"
                        >
                            Enquire About {{ pkg.name }}
                            <ArrowRight class="h-4 w-4" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
