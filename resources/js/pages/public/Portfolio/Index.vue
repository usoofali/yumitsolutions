<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PortfolioItem } from '@/types';

defineProps<{
    projects: PortfolioItem[];
    categories: string[];
    selectedCategory: string;
}>();

const filterByCategory = (category: string) => {
    router.get('/portfolio', category ? { category } : {}, { preserveState: true });
};
</script>

<template>
    <PublicLayout
        title="Solutions & Portfolio"
        description="Explore real software, web portal, cybersecurity, and infrastructure solutions delivered by YUM IT Solutions Ltd."
    >
        <section class="bg-slate-950 text-white py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400 mb-3">
                    Solutions &amp; Portfolio
                </p>
                <h1 class="text-4xl font-bold tracking-tight">
                    Proven Engineering Across Industries
                </h1>
                <p class="mt-4 text-slate-300 max-w-2xl">
                    Selected projects delivered for businesses and institutions. Confidential client engagements are anonymized to protect client privacy.
                </p>
            </div>
        </section>

        <section class="py-12 bg-slate-50 min-h-[60vh]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap gap-2 mb-8">
                    <button
                        type="button"
                        class="rounded-full px-4 py-1.5 text-xs font-semibold transition-colors"
                        :class="
                            selectedCategory === ''
                                ? 'bg-slate-900 text-white'
                                : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100'
                        "
                        @click="filterByCategory('')"
                    >
                        All Categories
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat"
                        type="button"
                        class="rounded-full px-4 py-1.5 text-xs font-semibold transition-colors"
                        :class="
                            selectedCategory === cat
                                ? 'bg-slate-900 text-white'
                                : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100'
                        "
                        @click="filterByCategory(cat)"
                    >
                        {{ cat }}
                    </button>
                </div>

                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <Link
                        v-for="project in projects"
                        :key="project.id"
                        :href="`/portfolio/${project.slug}`"
                        class="group rounded-xl border border-slate-200 bg-white p-6 hover:border-emerald-500/60 hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div>
                            <div class="text-xs font-semibold text-emerald-700">{{ project.category }}</div>
                            <h2 class="mt-2 text-lg font-bold text-slate-900 group-hover:text-emerald-700 transition-colors">
                                {{ project.title }}
                            </h2>
                            <p class="mt-2 text-sm text-slate-600 line-clamp-3">
                                {{ project.summary }}
                            </p>
                            <div v-if="project.technologies.length" class="mt-4 flex flex-wrap gap-1.5">
                                <span
                                    v-for="tech in project.technologies"
                                    :key="tech"
                                    class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700"
                                >
                                    {{ tech }}
                                </span>
                            </div>
                        </div>
                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <span>{{ project.client_name }}</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-emerald-700">
                                Case Study <ArrowRight class="h-3.5 w-3.5" />
                            </span>
                        </div>
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
