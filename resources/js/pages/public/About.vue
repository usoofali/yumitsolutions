<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Award, CheckCircle2, Compass, Shield, Target } from '@lucide/vue';
import { computed } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { CompanyProfile } from '@/types';

const page = usePage();
const company = computed(() => page.props.company as CompanyProfile | undefined);

const values = [
    {
        icon: Award,
        title: 'Engineering Excellence',
        description: 'We build clean, well-architected systems designed for maintainability, clarity, and longevity.',
    },
    {
        icon: Shield,
        title: 'Security & Reliability',
        description: 'Data protection, role-based access control, and verified backups are built in from day one.',
    },
    {
        icon: Target,
        title: 'Business-Focused Solutions',
        description: 'Technology is a means to an end: streamlined operations, lower risk, and measurable growth.',
    },
    {
        icon: Compass,
        title: 'Professional Accountability',
        description: 'We stand behind the systems we deploy with transparent communication and long-term support.',
    },
];
</script>

<template>
    <PublicLayout
        title="About Us"
        description="Learn about YUM IT Solutions Ltd, our mission, vision, core values, and commitment to long-term technology partnerships."
    >
        <section class="bg-slate-950 text-white py-16 lg:py-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400 mb-3">
                    About {{ company?.company_name ?? 'YUM IT Solutions Ltd' }}
                </p>
                <h1 class="text-4xl sm:text-5xl font-bold tracking-tight max-w-3xl">
                    Engineering Technology. Empowering Businesses.
                </h1>
                <p class="mt-6 text-lg text-slate-300 max-w-3xl leading-relaxed">
                    YUM IT Solutions Ltd is a technology solutions and software engineering company helping businesses and institutions adopt, maintain, secure, and continuously improve the digital systems they depend on.
                </p>
            </div>
        </section>

        <section class="py-16 lg:py-20 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-12">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-8">
                    <h2 class="text-2xl font-bold text-slate-900">Our Mission</h2>
                    <p class="mt-4 text-slate-600 leading-relaxed">
                        To design, engineer, and support dependable, secure technology solutions that simplify business operations, protect digital assets, and enable sustainable organizational growth.
                    </p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-8">
                    <h2 class="text-2xl font-bold text-slate-900">Our Vision</h2>
                    <p class="mt-4 text-slate-600 leading-relaxed">
                        To be the trusted long-term technology partner for ambitious businesses and institutions—known for engineering integrity, operational reliability, and continuous value delivery.
                    </p>
                </div>
            </div>
        </section>

        <section class="py-16 bg-slate-50 border-y border-slate-200/70">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-3xl font-bold text-slate-900 mb-10">Core Values &amp; Philosophy</h2>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div
                        v-for="v in values"
                        :key="v.title"
                        class="rounded-xl border border-slate-200 bg-white p-6"
                    >
                        <component :is="v.icon" class="h-6 w-6 text-emerald-600 mb-4" />
                        <h3 class="font-semibold text-slate-900">{{ v.title }}</h3>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ v.description }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-16 lg:py-20 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-8">
                <div class="max-w-2xl">
                    <h2 class="text-3xl font-bold text-slate-900">Our Commitment to Clients</h2>
                    <ul class="mt-5 space-y-3 text-slate-600">
                        <li class="flex items-start gap-2.5">
                            <CheckCircle2 class="h-5 w-5 text-emerald-600 shrink-0 mt-0.5" />
                            <span>Clear scope, transparent quotations, and accountable project delivery.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <CheckCircle2 class="h-5 w-5 text-emerald-600 shrink-0 mt-0.5" />
                            <span>Strict confidentiality for client data, source code, and business records.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <CheckCircle2 class="h-5 w-5 text-emerald-600 shrink-0 mt-0.5" />
                            <span>Ongoing maintenance and technical support so your systems never stagnate.</span>
                        </li>
                    </ul>
                </div>
                <Link
                    href="/contact?type=consultation"
                    class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-6 py-3.5 text-sm font-semibold text-white hover:bg-slate-800 transition-colors"
                >
                    Partner With Us
                    <ArrowRight class="h-4 w-4 text-emerald-400" />
                </Link>
            </div>
        </section>
    </PublicLayout>
</template>
