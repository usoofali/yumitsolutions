<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Building2, CheckCircle2, FolderKanban, Inbox } from '@lucide/vue';
import {
    ArcElement,
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Title,
    Tooltip,
} from 'chart.js';
import { computed, ref } from 'vue';
import { Bar, Doughnut } from 'vue-chartjs';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, LeadItem } from '@/types';

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale, ArcElement);

const props = defineProps<{
    stats: {
        total_clients: number;
        active_clients: number;
        new_enquiries: number;
        active_projects: number;
        completed_projects: number;
        active_services: number;
    };
    projectStatusDistribution: Record<string, number>;
    acquisitionTrend: {
        labels: string[];
        leads: number[];
        clients: number[];
    };
    recentLeads: LeadItem[];
    upcomingFollowUps: Array<{
        id: number;
        reference_number: string;
        name: string;
        organization: string | null;
        follow_up_date: string;
        status: string;
    }>;
    filters: { from: string; to: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin Dashboard', href: '/admin' },
];

const from = ref(props.filters.from);
const to = ref(props.filters.to);

const applyFilter = () => {
    router.get('/admin', {
        ...(from.value ? { from: from.value } : {}),
        ...(to.value ? { to: to.value } : {}),
    }, { preserveState: true });
};

const barData = computed(() => ({
    labels: props.acquisitionTrend.labels,
    datasets: [
        {
            label: 'Leads',
            backgroundColor: '#0f172a',
            data: props.acquisitionTrend.leads,
        },
        {
            label: 'Clients',
            backgroundColor: '#10b981',
            data: props.acquisitionTrend.clients,
        },
    ],
}));

const doughnutData = computed(() => ({
    labels: Object.keys(props.projectStatusDistribution).map((k) => k.replace('_', ' ')),
    datasets: [
        {
            backgroundColor: ['#10b981', '#0f172a', '#3b82f6', '#f59e0b', '#8b5cf6', '#ef4444'],
            data: Object.values(props.projectStatusDistribution),
        },
    ],
}));
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Admin Dashboard" />

        <div class="p-6 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Business Management Dashboard</h1>
                    <p class="text-sm text-muted-foreground">
                        Real-time overview of clients, enquiries, and project delivery.
                    </p>
                </div>
                <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                    <input v-model="from" type="date" class="rounded-md border bg-background px-2.5 py-1.5 text-xs" />
                    <span class="text-xs text-muted-foreground">to</span>
                    <input v-model="to" type="date" class="rounded-md border bg-background px-2.5 py-1.5 text-xs" />
                    <button type="submit" class="rounded-md bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground">
                        Filter
                    </button>
                </form>
            </div>

            <!-- KPI Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center justify-between text-sm text-muted-foreground">
                        <span>Total Clients</span>
                        <Building2 class="h-4 w-4 text-emerald-600" />
                    </div>
                    <div class="mt-2 text-3xl font-bold">{{ stats.total_clients }}</div>
                    <div class="mt-1 text-xs text-muted-foreground">{{ stats.active_clients }} active clients</div>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center justify-between text-sm text-muted-foreground">
                        <span>New Enquiries</span>
                        <Inbox class="h-4 w-4 text-emerald-600" />
                    </div>
                    <div class="mt-2 text-3xl font-bold">{{ stats.new_enquiries }}</div>
                    <div class="mt-1 text-xs text-muted-foreground">Awaiting initial contact</div>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center justify-between text-sm text-muted-foreground">
                        <span>Active Projects</span>
                        <FolderKanban class="h-4 w-4 text-emerald-600" />
                    </div>
                    <div class="mt-2 text-3xl font-bold">{{ stats.active_projects }}</div>
                    <div class="mt-1 text-xs text-muted-foreground">In delivery pipeline</div>
                </div>

                <div class="rounded-xl border bg-card p-5">
                    <div class="flex items-center justify-between text-sm text-muted-foreground">
                        <span>Completed Projects</span>
                        <CheckCircle2 class="h-4 w-4 text-emerald-600" />
                    </div>
                    <div class="mt-2 text-3xl font-bold">{{ stats.completed_projects }}</div>
                    <div class="mt-1 text-xs text-muted-foreground">{{ stats.active_services }} active services</div>
                </div>
            </div>

            <!-- Charts -->
            <div class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 rounded-xl border bg-card p-6">
                    <h2 class="font-semibold mb-4">Lead &amp; Client Acquisition (6 Months)</h2>
                    <div class="h-64">
                        <Bar :data="barData" :options="{ responsive: true, maintainAspectRatio: false }" />
                    </div>
                </div>

                <div class="lg:col-span-5 rounded-xl border bg-card p-6">
                    <h2 class="font-semibold mb-4">Project Status Distribution</h2>
                    <div v-if="Object.keys(projectStatusDistribution).length" class="h-64">
                        <Doughnut :data="doughnutData" :options="{ responsive: true, maintainAspectRatio: false }" />
                    </div>
                    <div v-else class="h-64 flex items-center justify-center text-sm text-muted-foreground">
                        No projects recorded yet.
                    </div>
                </div>
            </div>

            <!-- Recent Enquiries & Follow-ups -->
            <div class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 rounded-xl border bg-card">
                    <div class="flex items-center justify-between px-6 py-4 border-b">
                        <h2 class="font-semibold">Recent Website Enquiries</h2>
                        <Link href="/admin/leads" class="text-xs font-semibold text-emerald-600 hover:underline">
                            View all &rarr;
                        </Link>
                    </div>
                    <div class="divide-y text-sm">
                        <div v-for="lead in recentLeads" :key="lead.id" class="px-6 py-3 flex items-center justify-between">
                            <div>
                                <div class="font-medium">{{ lead.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ lead.reference_number }} &bull; {{ lead.service?.name ?? 'General' }}</div>
                            </div>
                            <span class="rounded-full bg-emerald-500/10 px-2.5 py-0.5 text-xs font-medium text-emerald-700 capitalize">
                                {{ lead.status.replace('_', ' ') }}
                            </span>
                        </div>
                        <div v-if="!recentLeads.length" class="px-6 py-6 text-center text-muted-foreground">No enquiries yet.</div>
                    </div>
                </div>

                <div class="lg:col-span-5 rounded-xl border bg-card">
                    <div class="px-6 py-4 border-b">
                        <h2 class="font-semibold">Upcoming Lead Follow-ups</h2>
                    </div>
                    <div class="divide-y text-sm">
                        <div v-for="item in upcomingFollowUps" :key="item.id" class="px-6 py-3 flex items-center justify-between">
                            <div>
                                <div class="font-medium">{{ item.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ item.reference_number }}</div>
                            </div>
                            <div class="text-xs font-mono text-amber-700">{{ item.follow_up_date.slice(0, 10) }}</div>
                        </div>
                        <div v-if="!upcomingFollowUps.length" class="px-6 py-6 text-center text-muted-foreground">No scheduled follow-ups.</div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
