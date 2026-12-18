<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2 } from '@lucide/vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

const phases = [
    {
        number: '01',
        title: 'Discovery',
        summary: 'Understand the client’s business, operational workflows, constraints, and requirements.',
        deliverables: ['Stakeholder interviews', 'Workflow & pain-point mapping', 'Success criteria'],
    },
    {
        number: '02',
        title: 'Planning',
        summary: 'Define the technical scope, database architecture, security controls, and delivery roadmap.',
        deliverables: ['System architecture blueprint', 'Milestone schedule', 'Transparent quotation'],
    },
    {
        number: '03',
        title: 'Engineering',
        summary: 'Design and develop the solution using clean, modular, maintainable engineering practices.',
        deliverables: ['Database & API engineering', 'Responsive UI implementation', 'Progress demos'],
    },
    {
        number: '04',
        title: 'Quality Assurance',
        summary: 'Verify functionality, security, data integrity, and performance before production release.',
        deliverables: ['Automated & functional testing', 'Security & access-control checks', 'User acceptance testing'],
    },
    {
        number: '05',
        title: 'Deployment',
        summary: 'Deliver and configure the production environment with SSL, backups, and monitoring.',
        deliverables: ['Production server setup', 'Backup & recovery configuration', 'Staff training'],
    },
    {
        number: '06',
        title: 'Maintenance',
        summary: 'Monitor, maintain, back up, and support the system for uninterrupted business operation.',
        deliverables: ['Security patches & updates', 'Uptime & health monitoring', 'SLA technical support'],
    },
    {
        number: '07',
        title: 'Continuous Improvement',
        summary: 'Introduce enhancements, integrations, and optimizations as your business needs evolve.',
        deliverables: ['Performance reviews', 'Feature iterations', 'Strategic technology advisory'],
    },
];
</script>

<template>
    <PublicLayout
        title="Our Approach"
        description="Explore YUM IT Solutions' 7-stage delivery methodology from Discovery and Engineering to long-term Maintenance and Continuous Improvement."
    >
        <section class="bg-slate-950 text-white py-16 lg:py-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400 mb-3">
                    Delivery Methodology
                </p>
                <h1 class="text-4xl sm:text-5xl font-bold tracking-tight max-w-3xl">
                    Built for Long-Term Operation, Not Just Launch Day
                </h1>
                <p class="mt-6 text-lg text-slate-300 max-w-3xl leading-relaxed">
                    Developing an application is only half the journey. Our seven-stage methodology ensures we take responsibility for architecture, security, deployment, and continuous operation.
                </p>
            </div>
        </section>

        <section class="py-16 lg:py-24 bg-white">
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 space-y-6">
                <div
                    v-for="phase in phases"
                    :key="phase.number"
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-6 sm:p-8 flex flex-col md:flex-row gap-6"
                >
                    <div class="shrink-0">
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-slate-900 text-emerald-400 font-bold text-lg">
                            {{ phase.number }}
                        </span>
                    </div>
                    <div class="flex-1">
                        <h2 class="text-xl font-bold text-slate-900">{{ phase.title }}</h2>
                        <p class="mt-2 text-slate-600 leading-relaxed">{{ phase.summary }}</p>
                        <div class="mt-4 flex flex-wrap gap-3">
                            <span
                                v-for="d in phase.deliverables"
                                :key="d"
                                class="inline-flex items-center gap-1.5 rounded-full bg-white border border-slate-200 px-3 py-1 text-xs font-medium text-slate-700"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5 text-emerald-600" />
                                {{ d }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="pt-8 text-center">
                    <Link
                        href="/contact?type=consultation"
                        class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-6 py-3.5 text-sm font-semibold text-white hover:bg-slate-800 transition-colors"
                    >
                        Start Your Project With Us
                        <ArrowRight class="h-4 w-4 text-emerald-400" />
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
