<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    BarChart3,
    Briefcase,
    Building2,
    CalendarDays,
    CreditCard,
    FileCheck,
    FileSpreadsheet,
    FileText,
    FolderKanban,
    Globe,
    Inbox,
    Layers,
    LayoutGrid,
    LifeBuoy,
    Receipt,
    Settings,
    ShieldCheck,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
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
import type { NavItem } from '@/types';

const page = usePage();
const permissions = computed(() => (page.props.auth as { permissions?: string[] } | undefined)?.permissions ?? []);
const can = (perm: string) => permissions.value.includes(perm);

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        { title: 'Dashboard', href: '/admin', icon: LayoutGrid, iconClass: 'text-orange-400' },
    ];

    if (can('leads.view')) {
        items.push({ title: 'Leads & Enquiries', href: '/admin/leads', icon: Inbox, iconClass: 'text-sky-400' });
    }
    if (can('clients.view')) {
        items.push({ title: 'Clients (CRM)', href: '/admin/clients', icon: Building2, iconClass: 'text-emerald-400' });
    }
    if (can('projects.view')) {
        items.push({ title: 'Projects', href: '/admin/projects', icon: FolderKanban, iconClass: 'text-indigo-400' });
    }
    if (can('quotations.view')) {
        items.push({ title: 'Quotations', href: '/admin/quotations', icon: FileCheck, iconClass: 'text-amber-400' });
    }
    if (can('invoices.view')) {
        items.push({ title: 'Invoices', href: '/admin/invoices', icon: FileSpreadsheet, iconClass: 'text-cyan-400' });
    }
    if (can('payments.view')) {
        items.push({ title: 'Payments', href: '/admin/payments', icon: CreditCard, iconClass: 'text-green-400' });
    }
    if (can('expenses.view')) {
        items.push({ title: 'Expenses', href: '/admin/expenses', icon: Receipt, iconClass: 'text-rose-400' });
    }
    if (can('reports.view')) {
        items.push({ title: 'Financial Reports', href: '/admin/reports', icon: BarChart3, iconClass: 'text-violet-400' });
    }
    if (can('maintenance.view')) {
        items.push({ title: 'Maintenance', href: '/admin/maintenance', icon: ShieldCheck, iconClass: 'text-teal-400' });
    }
    if (can('tickets.view')) {
        items.push({ title: 'Support Tickets', href: '/admin/tickets', icon: LifeBuoy, iconClass: 'text-pink-400' });
    }
    if (can('dashboard.view')) {
        items.push({ title: 'Calendar', href: '/admin/calendar', icon: CalendarDays, iconClass: 'text-yellow-400' });
    }
    if (can('services.view')) {
        items.push({ title: 'Service Catalog', href: '/admin/services', icon: Layers, iconClass: 'text-blue-400' });
    }
    if (can('cms.view')) {
        items.push({ title: 'Portfolio', href: '/admin/portfolio', icon: Briefcase, iconClass: 'text-purple-400' });
        items.push({ title: 'Insights & Blog', href: '/admin/insights', icon: FileText, iconClass: 'text-lime-400' });
    }
    if (can('users.view')) {
        items.push({ title: 'Users & Roles', href: '/admin/users', icon: Users, iconClass: 'text-fuchsia-400' });
    }
    if (can('settings.view')) {
        items.push({ title: 'Company Settings', href: '/admin/settings', icon: Settings, iconClass: 'text-orange-300' });
    }
    if (can('audit.view')) {
        items.push({ title: 'Audit Logs', href: '/admin/audit-logs', icon: Activity, iconClass: 'text-red-400' });
    }

    return items;
});

const footerNavItems: NavItem[] = [
    {
        title: 'Public Website',
        href: '/',
        icon: Globe,
        iconClass: 'text-orange-400',
    },
];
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
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
