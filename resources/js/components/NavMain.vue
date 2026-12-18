<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { ref, watch } from 'vue';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavGroup, NavItem } from '@/types';

const props = defineProps<{
    items?: NavItem[];
    groups?: NavGroup[];
}>();

const { isCurrentUrl, currentUrl } = useCurrentUrl();

const openGroups = ref<Record<string, boolean>>({});

const ensureActiveGroupOpen = () => {
    for (const group of props.groups ?? []) {
        if (openGroups.value[group.title] === undefined) {
            openGroups.value[group.title] = false;
        }
        if (group.items.some((item) => isCurrentUrl(item.href))) {
            openGroups.value[group.title] = true;
        }
    }
};

watch(
    () => [currentUrl.value, props.groups],
    ensureActiveGroupOpen,
    { immediate: true },
);

const toggleGroup = (title: string) => {
    openGroups.value[title] = !openGroups.value[title];
};
</script>

<template>
    <SidebarGroup v-if="items?.length" class="px-2 py-0">
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="item.title"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" :class="item.iconClass" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>

    <SidebarGroup
        v-for="group in groups"
        :key="group.title"
        class="px-2 py-1"
    >
        <button
            type="button"
            class="flex w-full items-center justify-between px-2 py-1.5 text-left text-[11px] font-semibold tracking-wider text-sidebar-foreground/60 uppercase transition-colors hover:text-sidebar-foreground group-data-[collapsible=icon]:hidden"
            @click="toggleGroup(group.title)"
        >
            <SidebarGroupLabel class="h-auto p-0 text-inherit">
                {{ group.title }}
            </SidebarGroupLabel>
            <ChevronDown
                class="h-3.5 w-3.5 shrink-0 transition-transform duration-200"
                :class="{ '-rotate-90': !openGroups[group.title] }"
            />
        </button>

        <SidebarMenu v-show="openGroups[group.title]" class="mt-0.5">
            <SidebarMenuItem v-for="item in group.items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="item.title"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" :class="item.iconClass" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
