<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Toaster } from '@/components/ui/sonner';
import { home } from '@/routes';
import type { CompanyProfile } from '@/types';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const company = computed(() => page.props.company as CompanyProfile | undefined);
const logoSrc = computed(() => {
    const path = company.value?.logo_path;
    if (!path || path === 'branding/yum-logo.png') {
        return '/images/yum-logo.png';
    }
    return `/storage/${path}`;
});
</script>

<template>
    <div class="yum-auth-texture relative flex min-h-svh flex-col items-center justify-center p-6 md:p-10">
        <div class="absolute top-4 right-4">
            <ThemeToggle />
        </div>
        <div class="w-full max-w-md space-y-6">
            <div class="rounded-2xl border border-white/15 border-t-4 border-t-orange-500 bg-white/95 dark:bg-slate-900/95 dark:text-slate-100 backdrop-blur-xl p-8 shadow-2xl text-slate-900">
                <div class="flex flex-col items-center gap-4 mb-6">
                    <Link :href="home()" class="flex flex-col items-center gap-2">
                        <img
                            :src="logoSrc"
                            :alt="company?.company_name ?? 'YUM IT SOLUTIONS LIMITED'"
                            class="h-16 w-auto object-contain"
                        />
                    </Link>
                    <div class="text-center">
                        <div class="text-xs font-bold uppercase tracking-widest text-orange-600">
                            {{ company?.company_name ?? 'YUM IT SOLUTIONS LIMITED' }}
                        </div>
                        <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ title }}
                        </h1>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            {{ description }}
                        </p>
                    </div>
                </div>

                <slot />
            </div>

            <div class="text-center text-xs text-slate-400 space-y-1">
                <p>
                    {{ company?.tagline ?? 'Smart Solutions, Bold Innovations' }}
                    <span v-if="company?.rc_number"> &bull; RC: {{ company.rc_number }}</span>
                </p>
                <p>
                    <Link :href="home()" class="text-orange-400 hover:text-orange-300 underline-offset-4 hover:underline">
                        &larr; Return to Corporate Website
                    </Link>
                </p>
            </div>
        </div>

        <Toaster position="top-right" rich-colors />
    </div>
</template>
