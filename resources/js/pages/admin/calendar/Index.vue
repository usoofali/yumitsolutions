<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

defineProps<{
    events: Array<{
        type: string;
        title: string;
        date: string;
        href: string;
    }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Business Calendar', href: '/admin/calendar' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Business Calendar" />

        <div class="p-6 max-w-5xl space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Business Calendar &amp; Reminders</h1>
                <p class="text-sm text-muted-foreground">
                    Centralized schedule of project deadlines, invoice due dates, quotation expiries, contract renewals, and follow-ups.
                </p>
            </div>

            <div class="rounded-xl border bg-card divide-y">
                <div v-for="(ev, idx) in events" :key="idx" class="px-5 py-3.5 flex items-center justify-between text-sm">
                    <div>
                        <span class="inline-block rounded bg-muted px-2 py-0.5 text-xs font-semibold mr-2">{{ ev.type }}</span>
                        <Link :href="ev.href" class="font-medium hover:underline">{{ ev.title }}</Link>
                    </div>
                    <span class="font-mono text-xs text-muted-foreground">{{ ev.date }}</span>
                </div>
                <div v-if="!events.length" class="p-8 text-center text-sm text-muted-foreground">
                    No upcoming deadlines or reminders scheduled.
                </div>
            </div>
        </div>
    </AppLayout>
</template>
