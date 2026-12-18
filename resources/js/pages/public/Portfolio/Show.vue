<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, ExternalLink } from '@lucide/vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PortfolioItem } from '@/types';

defineProps<{
    project: PortfolioItem;
}>();
</script>

<template>
    <PublicLayout
        :title="project.title"
        :description="project.summary ?? undefined"
    >
        <section class="bg-slate-950 text-white py-16">
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <Link
                    href="/portfolio"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-400 hover:text-emerald-300 mb-6"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    Back to Portfolio
                </Link>
                <div class="text-xs font-semibold uppercase tracking-widest text-emerald-400 mb-2">
                    {{ project.category }}
                </div>
                <h1 class="text-3xl sm:text-5xl font-bold tracking-tight">
                    {{ project.title }}
                </h1>
                <div class="mt-4 flex flex-wrap gap-6 text-sm text-slate-300">
                    <span>Client: <strong class="text-white">{{ project.client_name }}</strong></span>
                    <span v-if="project.completion_date">Completed: <strong class="text-white">{{ project.completion_date }}</strong></span>
                </div>
            </div>
        </section>

        <section class="py-16 bg-white">
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 space-y-10">
                <div v-if="project.summary" class="text-lg text-slate-700 leading-relaxed">
                    {{ project.summary }}
                </div>

                <div class="grid md:grid-cols-2 gap-8">
                    <div v-if="project.challenge" class="rounded-xl border border-slate-200 bg-slate-50 p-6">
                        <h2 class="text-lg font-bold text-slate-900 mb-3">Business Challenge</h2>
                        <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                            {{ project.challenge }}
                        </p>
                    </div>
                    <div v-if="project.solution" class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-6">
                        <h2 class="text-lg font-bold text-slate-900 mb-3">Solution Implemented</h2>
                        <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                            {{ project.solution }}
                        </p>
                    </div>
                </div>

                <div v-if="project.technologies.length">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 mb-3">
                        Technologies Used
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="tech in project.technologies"
                            :key="tech"
                            class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-800"
                        >
                            {{ tech }}
                        </span>
                    </div>
                </div>

                <div class="pt-6 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4">
                    <a
                        v-if="project.project_url"
                        :href="project.project_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:underline"
                    >
                        Visit Live Project
                        <ExternalLink class="h-4 w-4" />
                    </a>
                    <Link
                        href="/contact?type=quotation"
                        class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition-colors"
                    >
                        Discuss a Similar Project
                        <ArrowRight class="h-4 w-4 text-emerald-400" />
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
