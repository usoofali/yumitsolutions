<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { ServiceCategoryItem, ServiceItem, VisitorCurrency } from '@/types';

defineProps<{
    categories: ServiceCategoryItem[];
}>();

const page = usePage();
const visitorCurrency = computed(
    () => (page.props.visitorCurrency as VisitorCurrency | undefined) ?? { code: 'NGN', symbol: '₦', isNigeria: true, country: 'NG' },
);

const formatServicePrice = (svc: ServiceItem) => {
    const raw = visitorCurrency.value.code === 'USD' ? svc.usd_price : svc.default_price;
    if (!raw) return null;
    return `${visitorCurrency.value.symbol}${Number(raw).toLocaleString()}`;
};
</script>

<template>
    <PublicLayout
        title="Services"
        description="Explore YUM IT Solutions' software engineering, website development, maintenance, cybersecurity, infrastructure, digital marketing, and training services."
    >
        <section class="bg-slate-950 text-white py-16 lg:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-orange-400 mb-3">
                    Service Catalog
                </p>
                <h1 class="text-4xl sm:text-5xl font-bold tracking-tight max-w-3xl">
                    Technology Services Built for Business Reliability
                </h1>
                <p class="mt-4 text-slate-300 max-w-2xl">
                    From custom enterprise software to continuous maintenance and cybersecurity, every service is structured for measurable operational impact.
                </p>
            </div>
        </section>

        <section class="py-16 bg-slate-50">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-12">
                <div
                    v-for="category in categories"
                    :key="category.id"
                    class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8"
                >
                    <div class="border-b border-slate-100 pb-5 mb-6">
                        <h2 class="text-2xl font-bold text-slate-900">{{ category.name }}</h2>
                        <p class="mt-2 text-sm text-slate-600 max-w-3xl">{{ category.description }}</p>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div
                            v-for="service in category.services ?? []"
                            :key="service.id"
                            class="rounded-xl border border-slate-200 bg-slate-50/60 p-6 flex flex-col justify-between"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-lg font-semibold text-slate-900">{{ service.name }}</h3>
                                    <span class="shrink-0 rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-medium text-orange-800 capitalize">
                                        {{ formatServicePrice(service) ?? service.pricing_method }}
                                    </span>
                                </div>
                                <p class="mt-2 text-sm text-slate-600">
                                    {{ service.short_description }}
                                </p>
                            </div>

                            <div class="mt-5 pt-4 border-t border-slate-200/70 flex items-center justify-between">
                                <span v-if="service.estimated_duration" class="text-xs text-slate-500">
                                    Est. {{ service.estimated_duration }}
                                </span>
                                <Link
                                    :href="`/services/${service.slug}`"
                                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-orange-700 hover:text-orange-800"
                                >
                                    View Details
                                    <ArrowRight class="h-4 w-4" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
