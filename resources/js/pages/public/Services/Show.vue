<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, CheckCircle2, Clock, Tag } from '@lucide/vue';
import { computed } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PortfolioItem, ServiceItem, VisitorCurrency } from '@/types';

const props = defineProps<{
    service: ServiceItem;
    relatedPortfolio: PortfolioItem[];
}>();

const page = usePage();
const visitorCurrency = computed(
    () => (page.props.visitorCurrency as VisitorCurrency | undefined) ?? { code: 'NGN', symbol: '₦', isNigeria: true, country: 'NG' },
);

const localizedPrice = computed(() => {
    const raw = visitorCurrency.value.code === 'USD' ? props.service.usd_price : props.service.default_price;
    if (!raw) return null;
    return `${visitorCurrency.value.symbol}${Number(raw).toLocaleString()}`;
});
</script>

<template>
    <PublicLayout
        :title="service.name"
        :description="service.short_description ?? undefined"
    >
        <section class="bg-slate-950 text-white py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Link
                    href="/services"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-orange-400 hover:text-orange-300 mb-6"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    Back to All Services
                </Link>
                <p class="text-xs font-semibold uppercase tracking-widest text-slate-400 mb-2">
                    {{ service.category?.name }}
                </p>
                <h1 class="text-3xl sm:text-5xl font-bold tracking-tight max-w-3xl">
                    {{ service.name }}
                </h1>
                <p class="mt-4 text-lg text-slate-300 max-w-3xl">
                    {{ service.short_description }}
                </p>
                <div class="mt-6 flex flex-wrap gap-4 text-xs text-slate-300">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-900 border border-slate-800 px-3.5 py-1.5 capitalize">
                        <Tag class="h-3.5 w-3.5 text-orange-400" />
                        Pricing: {{ service.pricing_method }}
                        <template v-if="localizedPrice">
                            ({{ localizedPrice }})
                        </template>
                    </span>
                    <span
                        v-if="service.estimated_duration"
                        class="inline-flex items-center gap-1.5 rounded-full bg-slate-900 border border-slate-800 px-3.5 py-1.5"
                    >
                        <Clock class="h-3.5 w-3.5 text-orange-400" />
                        {{ service.estimated_duration }}
                    </span>
                </div>
            </div>
        </section>

        <section class="py-16 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-12">
                <div class="lg:col-span-8 space-y-10">
                    <div v-if="service.description">
                        <h2 class="text-2xl font-bold text-slate-900 mb-3">Service Overview</h2>
                        <p class="text-slate-600 leading-relaxed whitespace-pre-line">
                            {{ service.description }}
                        </p>
                    </div>

                    <div v-if="service.business_problems?.length" class="rounded-xl border border-slate-200 bg-slate-50 p-6">
                        <h2 class="text-lg font-bold text-slate-900 mb-4">Business Problems Addressed</h2>
                        <ul class="space-y-2.5 text-sm text-slate-700">
                            <li v-for="item in service.business_problems" :key="item" class="flex items-start gap-2.5">
                                <CheckCircle2 class="h-4 w-4 text-rose-500 shrink-0 mt-0.5" />
                                <span>{{ item }}</span>
                            </li>
                        </ul>
                    </div>

                    <div v-if="service.benefits?.length" class="rounded-xl border border-orange-200 bg-orange-50/50 p-6">
                        <h2 class="text-lg font-bold text-slate-900 mb-4">Key Benefits to Your Business</h2>
                        <ul class="space-y-2.5 text-sm text-slate-700">
                            <li v-for="item in service.benefits" :key="item" class="flex items-start gap-2.5">
                                <CheckCircle2 class="h-4 w-4 text-orange-600 shrink-0 mt-0.5" />
                                <span>{{ item }}</span>
                            </li>
                        </ul>
                    </div>

                    <div v-if="service.scope?.length">
                        <h2 class="text-xl font-bold text-slate-900 mb-4">Scope of Service</h2>
                        <ul class="grid sm:grid-cols-2 gap-3">
                            <li
                                v-for="item in service.scope"
                                :key="item"
                                class="rounded-lg border border-slate-200 p-3.5 text-sm text-slate-700 flex items-start gap-2"
                            >
                                <CheckCircle2 class="h-4 w-4 text-orange-600 shrink-0 mt-0.5" />
                                <span>{{ item }}</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="lg:col-span-4 space-y-6">
                    <div class="rounded-xl bg-slate-900 text-white p-6 space-y-4">
                        <h3 class="text-lg font-bold">Interested in This Service?</h3>
                        <p class="text-sm text-slate-300">
                            Request a tailored quotation or schedule a consultation with our engineering team.
                        </p>
                        <Link
                            :href="`/contact?type=service&service=${service.id}`"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-orange-500 px-5 py-3 text-sm font-semibold text-slate-950 hover:bg-orange-400 transition-colors"
                        >
                            Enquire About This Service
                            <ArrowRight class="h-4 w-4" />
                        </Link>
                    </div>

                    <div v-if="relatedPortfolio.length" class="rounded-xl border border-slate-200 bg-slate-50 p-6">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 mb-4">
                            Related Work
                        </h3>
                        <div class="space-y-4">
                            <Link
                                v-for="p in relatedPortfolio"
                                :key="p.id"
                                :href="`/portfolio/${p.slug}`"
                                class="block rounded-lg border border-slate-200 bg-white p-4 hover:border-orange-500 transition-colors"
                            >
                                <div class="text-xs font-semibold text-orange-700">{{ p.category }}</div>
                                <div class="mt-1 font-semibold text-sm text-slate-900">{{ p.title }}</div>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
