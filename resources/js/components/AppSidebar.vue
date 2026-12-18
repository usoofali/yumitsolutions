<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    BarChart3,
    Briefcase,
    Building2,
    CalendarDays,
    Cloud,
    CreditCard,
    FileCheck,
    FileSpreadsheet,
    FileText,
    FolderKanban,
    Inbox,
    Layers,
    LayoutGrid,
    LifeBuoy,
    Receipt,
    ServerCog,
    Settings,
    ShieldCheck,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavGroup, NavItem } from '@/types';

const page = usePage();
const permissions = computed(() => (page.props.auth as { permissions?: string[] } | undefined)?.permissions ?? []);
const can = (perm: string) => permissions.value.includes(perm);

const topNavItems: NavItem[] = [
    { title: 'Dashboard', href: '/admin', icon: LayoutGrid, iconClass: 'text-orange-400' },
];

const navGroups = computed<NavGroup[]>(() => {
    const groups: NavGroup[] = [
        {
            title: 'CRM & Delivery',
            items: [
                ...(can('leads.view') ? [{ title: 'Leads & Enquiries', href: '/admin/leads', icon: Inbox, iconClass: 'text-sky-400' }] : []),
                ...(can('clients.view') ? [{ title: 'Clients (CRM)', href: '/admin/clients', icon: Building2, iconClass: 'text-emerald-400' }] : []),
                ...(can('projects.view') ? [{ title: 'Projects', href: '/admin/projects', icon: FolderKanban, iconClass: 'text-indigo-400' }] : []),
            ],
        },
        {
            title: 'SaaS Products',
            items: [
                ...(can('saas.view') ? [{ title: 'SaaS Catalog', href: '/admin/saas-products', icon: Cloud, iconClass: 'text-orange-400' }] : []),
                ...(can('saas.view') ? [{ title: 'Subscriptions', href: '/admin/saas-subscriptions', icon: ServerCog, iconClass: 'text-amber-300' }] : []),
            ],
        },
        {
            title: 'Finance',
            items: [
                ...(can('quotations.view') ? [{ title: 'Quotations', href: '/admin/quotations', icon: FileCheck, iconClass: 'text-amber-400' }] : []),
                ...(can('invoices.view') ? [{ title: 'Invoices', href: '/admin/invoices', icon: FileSpreadsheet, iconClass: 'text-cyan-400' }] : []),
                ...(can('payments.view') ? [{ title: 'Payments', href: '/admin/payments', icon: CreditCard, iconClass: 'text-green-400' }] : []),
                ...(can('expenses.view') ? [{ title: 'Expenses', href: '/admin/expenses', icon: Receipt, iconClass: 'text-rose-400' }] : []),
                ...(can('reports.view') ? [{ title: 'Financial Reports', href: '/admin/reports', icon: BarChart3, iconClass: 'text-violet-400' }] : []),
            ],
        },
        {
            title: 'Support & Schedule',
            items: [
                ...(can('maintenance.view') ? [{ title: 'Maintenance', href: '/admin/maintenance', icon: ShieldCheck, iconClass: 'text-teal-400' }] : []),
                ...(can('tickets.view') ? [{ title: 'Support Tickets', href: '/admin/tickets', icon: LifeBuoy, iconClass: 'text-pink-400' }] : []),
                ...(can('dashboard.view') ? [{ title: 'Calendar', href: '/admin/calendar', icon: CalendarDays, iconClass: 'text-yellow-400' }] : []),
            ],
        },
        {
            title: 'Website & Catalog',
            items: [
                ...(can('services.view') ? [{ title: 'Service Catalog', href: '/admin/services', icon: Layers, iconClass: 'text-blue-400' }] : []),
                ...(can('cms.view') ? [{ title: 'Portfolio', href: '/admin/portfolio', icon: Briefcase, iconClass: 'text-purple-400' }] : []),
                ...(can('cms.view') ? [{ title: 'Insights & Blog', href: '/admin/insights', icon: FileText, iconClass: 'text-lime-400' }] : []),
            ],
        },
        {
            title: 'Administration',
            items: [
                ...(can('users.view') ? [{ title: 'Users & Roles', href: '/admin/users', icon: Users, iconClass: 'text-fuchsia-400' }] : []),
                ...(can('settings.view') ? [{ title: 'Company Settings', href: '/admin/settings', icon: Settings, iconClass: 'text-orange-300' }] : []),
                ...(can('audit.view') ? [{ title: 'Audit Logs', href: '/admin/audit-logs', icon: Activity, iconClass: 'text-red-400' }] : []),
            ],
        },
    ];

    return groups.filter((group) => group.items.length > 0);
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/admin">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="topNavItems" :groups="navGroups" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
