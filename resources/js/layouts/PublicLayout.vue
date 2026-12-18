<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Mail,
    MapPin,
    Menu,
    MessageCircle,
    Phone,
    ShieldCheck,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Toaster } from '@/components/ui/sonner';
import type { CompanyProfile, VisitorCurrency } from '@/types';

const props = withDefaults(
    defineProps<{
        title?: string;
        description?: string;
    }>(),
    {
        title: undefined,
        description: undefined,
    },
);

const page = usePage();
const mobileMenuOpen = ref(false);

const company = computed(
    () => (page.props.company as CompanyProfile | undefined) ?? {
        company_name: 'YUM IT SOLUTIONS LIMITED',
        rc_number: '8042677',
        tagline: 'Smart Solutions, Bold Innovations',
        email: 'yumitsolutions@gmail.com',
        phone: '+234 816 776 8410',
        whatsapp_number: '+2348167768410',
        address: 'No. 10 Dan Sarki Plaza, Opp. Mallam Yahaya Gusau, Federal Secretariat, Gusau, Zamfara State.',
        website_url: 'https://yumitsolutions.com',
        logo_path: 'branding/yum-logo.png',
        meta_title: 'YUM IT SOLUTIONS LIMITED',
        meta_description: '',
    },
);

const logoSrc = computed(() => {
    const path = company.value.logo_path;
    if (!path || path === 'branding/yum-logo.png') {
        return '/images/yum-logo.png';
    }
    return `/storage/${path}`;
});

const visitorCurrency = computed(
    () => (page.props.visitorCurrency as VisitorCurrency | undefined) ?? {
        code: 'NGN',
        symbol: '₦',
        isNigeria: true,
        country: 'NG',
    },
);

const switchCurrency = (code: 'NGN' | 'USD') => {
    router.post('/currency', { currency: code }, { preserveScroll: true });
};

const pageTitle = computed(() =>
    props.title
        ? `${props.title} | ${company.value.company_name}`
        : company.value.meta_title,
);

const pageDescription = computed(
    () => props.description || company.value.meta_description,
);

const whatsappHref = computed(() => {
    const digits = (company.value.whatsapp_number || '').replace(/\D+/g, '');
    return `https://wa.me/${digits}`;
});

const navLinks = [
    { label: 'Home', href: '/' },
    { label: 'About', href: '/about' },
    { label: 'Services', href: '/services' },
    { label: 'Products', href: '/products' },
    { label: 'Pricing', href: '/pricing' },
    { label: 'Portfolio', href: '/portfolio' },
    { label: 'Our Approach', href: '/approach' },
    { label: 'Insights', href: '/insights' },
    { label: 'Contact', href: '/contact' },
];

const isActive = (href: string) => {
    if (href === '/') {
        return page.url === '/';
    }
    return page.url.startsWith(href);
};
</script>

<template>
    <div class="min-h-screen flex flex-col bg-white text-slate-900 antialiased">
        <Head :title="pageTitle">
            <meta
                v-if="pageDescription"
                name="description"
                :content="pageDescription"
            />
        </Head>

        <!-- Top Utility Bar -->
        <div class="bg-slate-950 text-slate-300 text-xs border-b border-orange-500/30">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5">
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                    <span class="inline-flex items-center gap-1.5 text-orange-400 font-medium">
                        <ShieldCheck class="h-3.5 w-3.5 shrink-0" />
                        <span>{{ company.tagline }}</span>
                    </span>
                    <span v-if="company.rc_number" class="inline-flex items-center gap-1.5 text-slate-300 font-medium">
                        <span class="text-slate-600">&bull;</span>
                        <span>RC: {{ company.rc_number }}</span>
                    </span>
                </div>
                <div class="hidden sm:flex items-center gap-4">
                    <a
                        :href="`mailto:${company.email}`"
                        class="inline-flex items-center gap-1.5 hover:text-white transition-colors"
                    >
                        <Mail class="h-3.5 w-3.5 text-orange-400" />
                        {{ company.email }}
                    </a>
                    <a
                        :href="`tel:${company.phone}`"
                        class="hidden md:inline-flex items-center gap-1.5 hover:text-white transition-colors"
                    >
                        <Phone class="h-3.5 w-3.5 text-orange-400" />
                        {{ company.phone }}
                    </a>
                    <div class="inline-flex items-center rounded border border-slate-700 bg-slate-900 p-0.5 text-[11px]">
                        <button
                            type="button"
                            class="rounded px-2 py-0.5 font-semibold transition-colors"
                            :class="visitorCurrency.code === 'NGN' ? 'bg-orange-500 text-white' : 'text-slate-400 hover:text-white'"
                            @click="switchCurrency('NGN')"
                        >
                            ₦ NGN
                        </button>
                        <button
                            type="button"
                            class="rounded px-2 py-0.5 font-semibold transition-colors"
                            :class="visitorCurrency.code === 'USD' ? 'bg-orange-500 text-white' : 'text-slate-400 hover:text-white'"
                            @click="switchCurrency('USD')"
                        >
                            $ USD
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Primary Navigation -->
        <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200/80">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between gap-4">
                    <Link href="/" class="flex items-center gap-2.5 sm:gap-3 min-w-0 shrink-0">
                        <img
                            :src="logoSrc"
                            :alt="company.company_name"
                            class="h-10 sm:h-11 w-auto object-contain shrink-0"
                        />
                        <div class="leading-tight min-w-0">
                            <span class="block text-sm sm:text-base font-bold tracking-tight text-slate-900 truncate">
                                {{ company.company_name }}
                            </span>
                            <span class="hidden sm:block text-[11px] font-medium text-orange-600 truncate">
                                {{ company.tagline }}
                            </span>
                        </div>
                    </Link>

                    <nav class="hidden xl:flex items-center gap-1 shrink-0">
                        <Link
                            v-for="link in navLinks"
                            :key="link.href"
                            :href="link.href"
                            class="px-2.5 py-2 text-sm font-medium rounded-md whitespace-nowrap transition-colors"
                            :class="
                                isActive(link.href)
                                    ? 'text-orange-600 bg-orange-50'
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
                            "
                        >
                            {{ link.label }}
                        </Link>
                    </nav>

                    <div class="hidden xl:flex items-center gap-3 shrink-0">
                        <Link
                            href="/admin"
                            class="text-xs font-medium text-slate-500 hover:text-slate-900 whitespace-nowrap transition-colors"
                        >
                            Staff Portal
                        </Link>
                        <Link
                            href="/contact?type=consultation"
                            class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white whitespace-nowrap shadow-sm hover:bg-slate-800 transition-colors"
                        >
                            Request Consultation
                            <ArrowRight class="h-4 w-4 text-orange-400" />
                        </Link>
                    </div>

                    <button
                        type="button"
                        class="xl:hidden rounded-md p-2 text-slate-600 hover:bg-slate-100 shrink-0"
                        aria-label="Toggle Menu"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <X v-if="mobileMenuOpen" class="h-6 w-6" />
                        <Menu v-else class="h-6 w-6" />
                    </button>
                </div>
            </div>

            <!-- Mobile / Medium Screen Drawer -->
            <div
                v-if="mobileMenuOpen"
                class="xl:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-1 shadow-lg"
            >
                <Link
                    v-for="link in navLinks"
                    :key="link.href"
                    :href="link.href"
                    class="block rounded-md px-3 py-2 text-sm font-medium"
                    :class="
                        isActive(link.href)
                            ? 'bg-orange-50 text-orange-600'
                            : 'text-slate-700 hover:bg-slate-100'
                    "
                    @click="mobileMenuOpen = false"
                >
                    {{ link.label }}
                </Link>
                <div class="pt-3 border-t border-slate-100 flex flex-col gap-2">
                    <Link
                        href="/contact?type=consultation"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white"
                        @click="mobileMenuOpen = false"
                    >
                        Request Consultation
                    </Link>
                    <Link
                        href="/admin"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700"
                        @click="mobileMenuOpen = false"
                    >
                        Staff Portal
                    </Link>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Corporate Footer -->
        <footer class="bg-slate-950 text-slate-300 border-t border-slate-800">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-14">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="rounded-lg bg-white p-1">
                                <img :src="logoSrc" :alt="company.company_name" class="h-10 w-auto object-contain" />
                            </div>
                            <div>
                                <span class="block text-base font-bold text-white">
                                    {{ company.company_name }}
                                </span>
                                <span v-if="company.rc_number" class="text-xs text-orange-400 font-medium">
                                    RC: {{ company.rc_number }}
                                </span>
                            </div>
                        </div>
                        <p class="text-sm text-slate-400 leading-relaxed">
                            {{ company.tagline }} We partner with businesses to architect, build, secure, and maintain mission-critical technology systems.
                        </p>
                        <a
                            :href="whatsappHref"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded-lg bg-orange-500/15 border border-orange-500/40 px-3.5 py-2 text-xs font-semibold text-orange-300 hover:bg-orange-500/25 transition-colors"
                        >
                            <MessageCircle class="h-4 w-4" />
                            Chat on WhatsApp
                        </a>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-4">
                            Company
                        </h3>
                        <ul class="space-y-2.5 text-sm">
                            <li><Link href="/about" class="hover:text-white transition-colors">About Us</Link></li>
                            <li><Link href="/approach" class="hover:text-white transition-colors">Our Approach</Link></li>
                            <li><Link href="/portfolio" class="hover:text-white transition-colors">Solutions &amp; Portfolio</Link></li>
                            <li><Link href="/insights" class="hover:text-white transition-colors">Insights &amp; Resources</Link></li>
                            <li><Link href="/contact" class="hover:text-white transition-colors">Contact Us</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-4">
                            Core Capabilities
                        </h3>
                        <ul class="space-y-2.5 text-sm">
                            <li><Link href="/services" class="hover:text-white transition-colors">Software Engineering</Link></li>
                            <li><Link href="/products" class="hover:text-white transition-colors">SaaS Products</Link></li>
                            <li><Link href="/services" class="hover:text-white transition-colors">Website Development</Link></li>
                            <li><Link href="/services" class="hover:text-white transition-colors">Maintenance &amp; Support</Link></li>
                            <li><Link href="/services" class="hover:text-white transition-colors">Cybersecurity &amp; Consulting</Link></li>
                            <li><Link href="/services" class="hover:text-white transition-colors">IT Infrastructure &amp; Training</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-white uppercase tracking-wider mb-4">
                            Contact Details
                        </h3>
                        <ul class="space-y-3 text-sm text-slate-400">
                            <li class="flex items-start gap-2.5">
                                <MapPin class="h-4 w-4 text-orange-400 shrink-0 mt-0.5" />
                                <span>{{ company.address }}</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <Phone class="h-4 w-4 text-orange-400 shrink-0" />
                                <a :href="`tel:${company.phone}`" class="hover:text-white transition-colors">
                                    {{ company.phone }}
                                </a>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <Mail class="h-4 w-4 text-orange-400 shrink-0" />
                                <a :href="`mailto:${company.email}`" class="hover:text-white transition-colors">
                                    {{ company.email }}
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="mt-12 pt-8 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
                    <p>&copy; {{ new Date().getFullYear() }} {{ company.company_name }}. All rights reserved.</p>
                    <p>Engineering Excellence &bull; Security &bull; Long-Term Partnership</p>
                </div>
            </div>
        </footer>

        <Toaster position="top-right" rich-colors />
    </div>
</template>
