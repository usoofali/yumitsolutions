<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

defineProps<{
    logs: {
        data: Array<{
            id: number;
            action: string;
            subject_type: string | null;
            subject_id: number | null;
            ip_address: string | null;
            created_at: string;
            user?: { id: number; name: string; email: string } | null;
        }>;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Audit Logs', href: '/admin/audit-logs' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Audit Logs" />

        <div class="p-6 space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Activity &amp; Audit Logs</h1>
                <p class="text-sm text-muted-foreground">Chronological record of administrative and system operations.</p>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Timestamp</th>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Action</th>
                            <th class="px-4 py-3">Subject</th>
                            <th class="px-4 py-3">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="px-4 py-3 text-xs text-muted-foreground">
                                {{ new Date(log.created_at).toLocaleString() }}
                            </td>
                            <td class="px-4 py-3 text-xs">{{ log.user?.name ?? 'System' }}</td>
                            <td class="px-4 py-3 font-mono text-xs font-semibold">{{ log.action }}</td>
                            <td class="px-4 py-3 text-xs text-muted-foreground">
                                {{ log.subject_type ? `${log.subject_type} #${log.subject_id}` : '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-muted-foreground">{{ log.ip_address ?? '—' }}</td>
                        </tr>
                        <tr v-if="!logs.data.length">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">No audit entries yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
