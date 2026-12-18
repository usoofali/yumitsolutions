<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2, Cloud } from '@lucide/vue';
import { computed } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { VisitorCurrency } from '@/types';

interface SaasProductRow {
    id: number;
    name: string;
    slug: string;
    target_audience: string | null;
    description: string | null;
    features: string[] | null;
    supported_billing_cycles: string[] | null;
    default_setup_fee: string;
    usd_setup_fee: string | null;
    default_annual_fee: string;
    usd_annual_fee: string | null;
    default_termly_fee: string;
    usd_termly_fee: string | null;
}

defineProps<{
    products: SaasProductRow[];
}>();

const page = usePage();
const visitorCurrency = computed(
    () => (page.props.visitorCurrency as VisitorCurrency | undefined) ?? { code: 'NGN', symbol: '₦', isNigeria: true, country: 'NG' },
);

const formatPrice = (ngn: string | null, usd: string | null) => {
    const raw = visitorCurrency.value.code === 'USD' ? usd : ngn;
    if (!raw || Number(raw) <= 0) return null;
    return `${visitorCurrency.value.symbol}${Number(raw).toLocaleString()}`;
};
</script>

<template>
    <PublicLayout
        title="SaaS Products"
        description="Explore YUM IT Solutions' ready-to-deploy SaaS platforms including Advanced College Management System and Advanced School Management System."
    >
        <section class="bg-slate-950 text-white py-16 lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="inline-flex items-center gap-2 rounded-full border border-orange-500/40 bg-orange-500/10 px-3.5 py-1 text-xs font-semibold text-orange-300 mb-4">
                    <Cloud class="h-3.5 w-3.5" />
                    Software as a Service (SaaS)
                </div>
                <h1 class="text-4xl sm:text-5xl font-bold tracking-tight max-w-3xl">
                    Ready-to-Deploy Institutional &amp; Business Platforms
                </h1>
                <p class="mt-4 text-slate-300 max-w-2xl">
                    Hosted, secured, and continuously maintained cloud systems for colleges, schools, and growing organizations. Showing pricing in
                    <strong class="text-white">{{ visitorCurrency.code }} ({{ visitorCurrency.symbol }})</strong>.
                </p>
            </div>
        </section>

        <section class="py-16 bg-slate-50">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-8">
                <div
                    v-for="product in products"
                    :key="product.id"
                    class="rounded-2xl border border-slate-200 bg-white p-8 shadow-xs flex flex-col justify-between"
                >
                    <div>
                        <span v-if="product.target_audience" class="inline-block rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-800">
                            {{ product.target_audience }}
                        </span>
                        <h2 class="mt-3 text-2xl font-bold text-slate-900">{{ product.name }}</h2>
                        <p class="mt-3 text-sm text-slate-600 leading-relaxed">{{ product.description }}</p>

                        <div class="mt-6 grid sm:grid-cols-3 gap-3 rounded-xl bg-slate-50 border border-slate-200 p-4 text-center">
                            <div v-if="formatPrice(product.default_setup_fee, product.usd_setup_fee)">
                                <div class="text-[11px] uppercase tracking-wider text-slate-500">One-Time Setup</div>
                                <div class="mt-1 font-mono font-bold text-slate-900">{{ formatPrice(product.default_setup_fee, product.usd_setup_fee) }}</div>
                            </div>
                            <div v-if="formatPrice(product.default_annual_fee, product.usd_annual_fee)">
                                <div class="text-[11px] uppercase tracking-wider text-slate-500">Annual Plan</div>
                                <div class="mt-1 font-mono font-bold text-orange-600">{{ formatPrice(product.default_annual_fee, product.usd_annual_fee) }}</div>
                            </div>
                            <div v-if="formatPrice(product.default_termly_fee, product.usd_termly_fee)">
                                <div class="text-[11px] uppercase tracking-wider text-slate-500">Termly Plan</div>
                                <div class="mt-1 font-mono font-bold text-orange-600">{{ formatPrice(product.default_termly_fee, product.usd_termly_fee) }}</div>
                            </div>
                        </div>

                        <ul v-if="product.features?.length" class="mt-6 space-y-2.5 text-sm text-slate-700">
                            <li v-for="feat in product.features" :key="feat" class="flex items-start gap-2.5">
                                <CheckCircle2 class="h-4 w-4 text-orange-500 shrink-0 mt-0.5" />
                                <span>{{ feat }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-8 pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <span class="text-xs text-slate-500 capitalize">
                            Cycles: {{ (product.supported_billing_cycles ?? []).join(', ') }}
                        </span>
                        <Link
                            href="/contact?type=quotation"
                            class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-600 transition-colors"
                        >
                            Request Deployment Quote
                            <ArrowRight class="h-4 w-4" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
