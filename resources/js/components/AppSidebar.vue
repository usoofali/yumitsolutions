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
        { title: 'Dashboard', href: '/admin', icon: LayoutGrid },
    ];

    if (can('leads.view')) {
        items.push({ title: 'Leads & Enquiries', href: '/admin/leads', icon: Inbox });
    }
    if (can('clients.view')) {
        items.push({ title: 'Clients (CRM)', href: '/admin/clients', icon: Building2 });
    }
    if (can('projects.view')) {
        items.push({ title: 'Projects', href: '/admin/projects', icon: FolderKanban });
    }
    if (can('quotations.view')) {
        items.push({ title: 'Quotations', href: '/admin/quotations', icon: FileCheck });
    }
    if (can('invoices.view')) {
        items.push({ title: 'Invoices', href: '/admin/invoices', icon: FileSpreadsheet });
    }
    if (can('payments.view')) {
        items.push({ title: 'Payments', href: '/admin/payments', icon: CreditCard });
    }
    if (can('expenses.view')) {
        items.push({ title: 'Expenses', href: '/admin/expenses', icon: Receipt });
    }
    if (can('reports.view')) {
        items.push({ title: 'Financial Reports', href: '/admin/reports', icon: BarChart3 });
    }
    if (can('maintenance.view')) {
        items.push({ title: 'Maintenance', href: '/admin/maintenance', icon: ShieldCheck });
    }
    if (can('tickets.view')) {
        items.push({ title: 'Support Tickets', href: '/admin/tickets', icon: LifeBuoy });
    }
    if (can('dashboard.view')) {
        items.push({ title: 'Calendar', href: '/admin/calendar', icon: CalendarDays });
    }
    if (can('services.view')) {
        items.push({ title: 'Service Catalog', href: '/admin/services', icon: Layers });
    }
    if (can('cms.view')) {
        items.push({ title: 'Portfolio', href: '/admin/portfolio', icon: Briefcase });
        items.push({ title: 'Insights & Blog', href: '/admin/insights', icon: FileText });
    }
    if (can('users.view')) {
        items.push({ title: 'Users & Roles', href: '/admin/users', icon: Users });
    }
    if (can('settings.view')) {
        items.push({ title: 'Company Settings', href: '/admin/settings', icon: Settings });
    }
    if (can('audit.view')) {
        items.push({ title: 'Audit Logs', href: '/admin/audit-logs', icon: Activity });
    }

    return items;
});

const footerNavItems: NavItem[] = [
    {
        title: 'Public Website',
        href: '/',
        icon: Globe,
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
