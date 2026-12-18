<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { CompanyProfile } from '@/types';

const page = usePage();
const company = computed(() => page.props.company as CompanyProfile | undefined);
const name = computed(() => company.value?.company_name ?? (page.props.name as string));
const logoSrc = computed(() =>
    company.value?.logo_path ? `/storage/${company.value.logo_path}` : '/images/yum-logo.png',
);
</script>

<template>
    <div class="flex items-center gap-2.5">
        <div class="flex aspect-square size-8 items-center justify-center rounded-md bg-white p-0.5 ring-1 ring-slate-200">
            <img :src="logoSrc" :alt="name" class="size-full object-contain" />
        </div>
        <div class="grid flex-1 text-left text-sm">
            <span class="mb-0.5 truncate leading-tight font-semibold">{{ name }}</span>
        </div>
    </div>
</template>
