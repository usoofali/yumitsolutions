<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CheckCircle2,
    Code2,
    Cpu,
    Globe,
    GraduationCap,
    Layers,
    Lock,
    Quote,
    Server,
    ShieldCheck,
    Star,
    TrendingUp,
    Wrench,
} from '@lucide/vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type {
    BlogPostItem,
    PortfolioItem,
    ServiceCategoryItem,
    TestimonialItem,
} from '@/types';

defineProps<{
    categories: ServiceCategoryItem[];
    featuredPortfolio: PortfolioItem[];
    testimonials: TestimonialItem[];
    latestInsights: BlogPostItem[];
}>();

const iconMap: Record<string, unknown> = {
    Code2,
    Globe,
    ShieldCheck,
    Lock,
    Server,
    TrendingUp,
    GraduationCap,
};

const challenges = [
    {
        problem: 'Manual Spreadsheets & Fragmented Operations',
        solution:
            'Custom web-based management systems that unify clients, operations, approvals, and reporting in one secure database.',
    },
    {
        problem: 'Abandoned Software After Launch',
        solution:
            'Structured maintenance retainers covering security updates, verified backups, uptime monitoring, and continuous improvements.',
    },
    {
        problem: 'Security Exposure & Unreliable Backups',
        solution:
            'Hardened architectures, role-based access control, vulnerability reviews, and tested disaster recovery procedures.',
    },
    {
        problem: 'Weak Digital Credibility',
        solution:
            'Authoritative corporate websites and digital portals engineered to communicate competence and convert qualified enquiries.',
    },
];

const approachSteps = [
    { step: '01', title: 'Discovery', text: 'Understand your business operations, challenges, and measurable goals.' },
    { step: '02', title: 'Planning', text: 'Define system architecture, scope, milestones, and security requirements.' },
    { step: '03', title: 'Engineering', text: 'Build clean, modular, maintainable software following modern standards.' },
    { step: '04', title: 'Quality Assurance', text: 'Rigorous functional, security, and performance verification.' },
    { step: '05', title: 'Deployment', text: 'Controlled production rollout, SSL, monitoring, and team onboarding.' },
    { step: '06', title: 'Maintenance & Evolution', text: 'Long-term support, backups, updates, and continuous improvement.' },
];
</script>

<template>
    <PublicLayout
        title="Home"
        description="We design, engineer and support technology solutions that help businesses streamline operations, protect their digital assets and grow with confidence."
    >
        <!-- 1. Hero Section -->
        <section class="relative overflow-hidden bg-slate-950 text-white">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(249,115,22,0.22),transparent_55%)]" />
            <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12 sm:py-16 lg:py-24 grid lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-8">
                    <div class="inline-flex flex-wrap items-center gap-2 rounded-full border border-orange-500/40 bg-orange-500/10 px-3.5 py-1 text-[11px] sm:text-xs font-semibold text-orange-300 mb-5 sm:mb-6">
                        <Cpu class="h-3.5 w-3.5 shrink-0" />
                        <span>Smart Solutions, Bold Innovations &bull; RC: 8042677</span>
                    </div>
                    <h1 class="text-3xl sm:text-5xl lg:text-6xl font-bold tracking-tight leading-[1.12] text-white">
                        Technology That Works for Your Business. Today and Tomorrow.
                    </h1>
                    <p class="mt-4 sm:mt-6 text-base sm:text-xl text-slate-300 leading-relaxed max-w-2xl">
                        We design, engineer and support technology solutions that help businesses streamline operations, protect their digital assets and grow with confidence.
                    </p>
                    <div class="mt-8 sm:mt-10 flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3 sm:gap-4">
                        <Link
                            href="/contact?type=consultation"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-orange-500 px-6 py-3.5 text-sm font-semibold text-white shadow-lg hover:bg-orange-600 transition-colors"
                        >
                            Request a Consultation
                            <ArrowRight class="h-4 w-4" />
                        </Link>
                        <Link
                            href="/services"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-700 bg-slate-900/70 px-6 py-3.5 text-sm font-semibold text-white hover:bg-slate-800 transition-colors"
                        >
                            Explore Our Services
                        </Link>
                    </div>
                </div>
                <div class="lg:col-span-4 flex justify-center">
                    <div class="rounded-2xl border border-orange-500/30 bg-white/95 p-6 sm:p-8 shadow-2xl max-w-xs w-full text-center">
                        <img
                            src="/images/yum-logo.png"
                            alt="YUM IT SOLUTIONS LIMITED"
                            class="mx-auto h-28 sm:h-40 w-auto object-contain"
                        />
                        <div class="mt-4 pt-4 border-t border-slate-200">
                            <p class="text-xs font-bold tracking-wider text-slate-900 uppercase">
                                YUM IT SOLUTIONS LIMITED
                            </p>
                            <p class="text-xs font-medium text-orange-600 mt-1">
                                Engineering Technology. Empowering Businesses.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. Introduction to YUM IT Solutions -->
        <section class="py-16 lg:py-20 bg-white border-b border-slate-100">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7">
                    <p class="text-xs font-semibold uppercase tracking-widest text-orange-600 mb-2">
                        Who We Are
                    </p>
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">
                        A Long-Term Technology Partner — Not Just a Vendor
                    </h2>
                    <p class="mt-4 text-slate-600 leading-relaxed">
                        YUM IT Solutions Ltd is a software engineering and technology solutions company. We do not simply write code and walk away. We partner with organizations to understand operational bottlenecks, engineer dependable systems, secure infrastructure, and take long-term responsibility for maintenance and continuous improvement.
                    </p>
                </div>
                <div class="lg:col-span-5 grid grid-cols-2 gap-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
                        <div class="text-2xl font-bold text-slate-900">7</div>
                        <div class="mt-1 text-xs font-medium text-slate-600">Core Technology Practice Areas</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
                        <div class="text-2xl font-bold text-orange-600">Full-Cycle</div>
                        <div class="mt-1 text-xs font-medium text-slate-600">Discovery to Long-Term Care</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
                        <div class="text-2xl font-bold text-slate-900">Security</div>
                        <div class="mt-1 text-xs font-medium text-slate-600">Built Into Every Layer</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
                        <div class="text-2xl font-bold text-slate-900">SLA Care</div>
                        <div class="mt-1 text-xs font-medium text-slate-600">Structured Maintenance Plans</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Overview of Core Services -->
        <section class="py-16 lg:py-24 bg-slate-50">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-12">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-orange-600 mb-2">
                            Our Capabilities
                        </p>
                        <h2 class="text-3xl font-bold tracking-tight text-slate-900">
                            Comprehensive Technology Services
                        </h2>
                    </div>
                    <Link
                        href="/services"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-orange-700 hover:text-orange-800"
                    >
                        View all services
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div
                        v-for="category in categories"
                        :key="category.id"
                        class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs hover:shadow-md transition-shadow flex flex-col justify-between"
                    >
                        <div>
                            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-slate-900 text-orange-400 mb-4">
                                <component
                                    :is="iconMap[category.icon ?? 'Code2'] ?? Layers"
                                    class="h-5 w-5"
                                />
                            </div>
                            <h3 class="text-lg font-semibold text-slate-900">
                                {{ category.name }}
                            </h3>
                            <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                                {{ category.description }}
                            </p>
                        </div>
                        <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap gap-2">
                            <Link
                                v-for="svc in (category.services ?? []).slice(0, 2)"
                                :key="svc.id"
                                :href="`/services/${svc.slug}`"
                                class="text-xs font-medium text-orange-700 hover:underline"
                            >
                                {{ svc.name }} &rarr;
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. Business Challenges & Solutions -->
        <section class="py-16 lg:py-24 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mb-12">
                    <p class="text-xs font-semibold uppercase tracking-widest text-orange-600 mb-2">
                        Business Impact
                    </p>
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">
                        Solving Real Operational Challenges
                    </h2>
                </div>
                <div class="grid md:grid-cols-2 gap-6">
                    <div
                        v-for="item in challenges"
                        :key="item.problem"
                        class="rounded-xl border border-slate-200 p-6 bg-slate-50/60"
                    >
                        <div class="text-xs font-semibold uppercase tracking-wider text-rose-600">
                            Challenge
                        </div>
                        <h3 class="mt-1 text-lg font-semibold text-slate-900">
                            {{ item.problem }}
                        </h3>
                        <div class="mt-4 text-xs font-semibold uppercase tracking-wider text-orange-600">
                            YUM IT Solution
                        </div>
                        <p class="mt-1 text-sm text-slate-600 leading-relaxed">
                            {{ item.solution }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. Why Businesses Choose YUM IT Solutions -->
        <section class="py-16 bg-slate-900 text-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <h2 class="text-3xl font-bold tracking-tight">
                        Why Organizations Trust YUM IT Solutions
                    </h2>
                    <p class="mt-3 text-slate-300 text-sm">
                        Built on engineering discipline, security, and accountability.
                    </p>
                </div>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-6">
                        <CheckCircle2 class="h-6 w-6 text-orange-400 mb-3" />
                        <h3 class="font-semibold">Engineering Excellence</h3>
                        <p class="mt-2 text-sm text-slate-400">Clean, tested, modular systems built for real-world scale.</p>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-6">
                        <Lock class="h-6 w-6 text-orange-400 mb-3" />
                        <h3 class="font-semibold">Security &amp; Reliability</h3>
                        <p class="mt-2 text-sm text-slate-400">Role-based access, audit trails, and verified backups by default.</p>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-6">
                        <Wrench class="h-6 w-6 text-orange-400 mb-3" />
                        <h3 class="font-semibold">Long-Term Accountability</h3>
                        <p class="mt-2 text-sm text-slate-400">Structured maintenance and SLA support long after deployment.</p>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-6">
                        <TrendingUp class="h-6 w-6 text-orange-400 mb-3" />
                        <h3 class="font-semibold">Business-First Focus</h3>
                        <p class="mt-2 text-sm text-slate-400">Every technical decision is tied to measurable business value.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6. Featured Projects & Portfolio -->
        <section v-if="featuredPortfolio.length" class="py-16 lg:py-24 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-12">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-orange-600 mb-2">
                            Selected Work
                        </p>
                        <h2 class="text-3xl font-bold tracking-tight text-slate-900">
                            Featured Solutions &amp; Portfolio
                        </h2>
                    </div>
                    <Link
                        href="/portfolio"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-orange-700 hover:text-orange-800"
                    >
                        View all projects
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>

                <div class="grid md:grid-cols-3 gap-6">
                    <Link
                        v-for="project in featuredPortfolio"
                        :key="project.id"
                        :href="`/portfolio/${project.slug}`"
                        class="group rounded-xl border border-slate-200 bg-white p-6 hover:border-orange-500/60 hover:shadow-md transition-all flex flex-col justify-between"
                    >
                        <div>
                            <div class="text-xs font-semibold text-orange-700">
                                {{ project.category }}
                            </div>
                            <h3 class="mt-2 text-lg font-semibold text-slate-900 group-hover:text-orange-700 transition-colors">
                                {{ project.title }}
                            </h3>
                            <p class="mt-2 text-sm text-slate-600 line-clamp-3">
                                {{ project.summary }}
                            </p>
                        </div>
                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <span>{{ project.client_name }}</span>
                            <span>{{ project.completion_date }}</span>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <!-- 7. Our Approach -->
        <section class="py-16 lg:py-24 bg-slate-50 border-y border-slate-200/70">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-12">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-orange-600 mb-2">
                            Delivery Methodology
                        </p>
                        <h2 class="text-3xl font-bold tracking-tight text-slate-900">
                            How We Deliver Dependable Systems
                        </h2>
                    </div>
                    <Link
                        href="/approach"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-orange-700 hover:text-orange-800"
                    >
                        Read our full approach
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div
                        v-for="item in approachSteps"
                        :key="item.step"
                        class="rounded-xl border border-slate-200 bg-white p-6"
                    >
                        <span class="text-xs font-bold tracking-widest text-orange-600">
                            STEP {{ item.step }}
                        </span>
                        <h3 class="mt-2 text-lg font-semibold text-slate-900">
                            {{ item.title }}
                        </h3>
                        <p class="mt-2 text-sm text-slate-600">
                            {{ item.text }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 8. Software Maintenance & Long-Term Support -->
        <section class="py-12 sm:py-16 lg:py-20 bg-slate-900 text-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 lg:gap-8">
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-orange-300 mb-3">
                        <ShieldCheck class="h-4 w-4" />
                        Continuous Care &amp; SLA Support
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">
                        We Take Responsibility for Long-Term System Operation
                    </h2>
                    <p class="mt-3 text-slate-300 text-sm sm:text-base leading-relaxed">
                        Choose from Basic Care, Professional Care, or Enterprise Care maintenance plans—covering routine updates, security reviews, automated backups, performance monitoring, and priority technical support.
                    </p>
                </div>
                <Link
                    href="/contact?type=service"
                    class="w-full sm:w-auto shrink-0 inline-flex items-center justify-center gap-2 rounded-lg bg-white px-6 py-3.5 text-sm font-semibold text-slate-950 hover:bg-slate-100 transition-colors"
                >
                    Discuss Maintenance Plans
                    <ArrowRight class="h-4 w-4" />
                </Link>
            </div>
        </section>

        <!-- 9. Client Testimonials -->
        <section v-if="testimonials.length" class="py-16 lg:py-24 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <p class="text-xs font-semibold uppercase tracking-widest text-orange-600 mb-2">
                        Client Feedback
                    </p>
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">
                        Trusted by Growing Organizations
                    </h2>
                </div>
                <div class="grid md:grid-cols-2 gap-6">
                    <div
                        v-for="t in testimonials"
                        :key="t.id"
                        class="rounded-xl border border-slate-200 bg-slate-50/70 p-7"
                    >
                        <div class="flex items-center justify-between mb-4">
                            <Quote class="h-6 w-6 text-orange-500" />
                            <div class="flex items-center gap-0.5 text-amber-500">
                                <Star
                                    v-for="n in t.rating"
                                    :key="n"
                                    class="h-4 w-4 fill-current"
                                />
                            </div>
                        </div>
                        <p class="text-slate-700 leading-relaxed italic">
                            "{{ t.quote }}"
                        </p>
                        <div class="mt-5 pt-4 border-t border-slate-200/70">
                            <div class="font-semibold text-slate-900 text-sm">{{ t.client_name }}</div>
                            <div class="text-xs text-slate-500">
                                {{ [t.role, t.company_name].filter(Boolean).join(' • ') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 10. Latest Insights -->
        <section v-if="latestInsights.length" class="py-16 lg:py-20 bg-slate-50 border-t border-slate-200/70">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-orange-600 mb-2">
                            Insights &amp; Resources
                        </p>
                        <h2 class="text-3xl font-bold tracking-tight text-slate-900">
                            Latest Engineering &amp; Business Insights
                        </h2>
                    </div>
                    <Link
                        href="/insights"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-orange-700 hover:text-orange-800"
                    >
                        All insights
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>
                <div class="grid md:grid-cols-3 gap-6">
                    <Link
                        v-for="post in latestInsights"
                        :key="post.id"
                        :href="`/insights/${post.slug}`"
                        class="rounded-xl border border-slate-200 bg-white p-6 hover:shadow-md transition-shadow flex flex-col justify-between"
                    >
                        <div>
                            <span class="text-xs font-semibold text-orange-700">{{ post.category }}</span>
                            <h3 class="mt-2 text-lg font-semibold text-slate-900">
                                {{ post.title }}
                            </h3>
                            <p class="mt-2 text-sm text-slate-600 line-clamp-3">
                                {{ post.excerpt }}
                            </p>
                        </div>
                        <div class="mt-4 text-xs font-medium text-orange-700">
                            Read article &rarr;
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <!-- 11. Consultation / Project Enquiry CTA -->
        <section class="py-12 sm:py-16 lg:py-20 bg-white">
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-2xl bg-slate-900 px-6 py-10 sm:py-12 sm:px-12 text-center text-white shadow-xl">
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">
                        Ready to Build or Upgrade Your Business Systems?
                    </h2>
                    <p class="mt-4 text-sm sm:text-base text-slate-300 max-w-2xl mx-auto">
                        Tell us about your operational goals, software project, or maintenance requirements. Our engineering team will respond promptly.
                    </p>
                    <div class="mt-8 flex flex-col sm:flex-row sm:flex-wrap justify-center gap-3 sm:gap-4">
                        <Link
                            href="/contact?type=quotation"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-orange-500 px-6 py-3 text-sm font-semibold text-slate-950 hover:bg-orange-400 transition-colors"
                        >
                            Request a Quotation
                            <ArrowRight class="h-4 w-4" />
                        </Link>
                        <Link
                            href="/contact?type=consultation"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-700 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800 transition-colors"
                        >
                            Book a Consultation
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
