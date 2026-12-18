<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { resolvedAppearance, updateAppearance } = useAppearance();

const toggleTheme = () => {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
};
</script>

<template>
    <button
        type="button"
        class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-border bg-background/80 text-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
        :aria-label="resolvedAppearance === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
        :title="resolvedAppearance === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
        @click="toggleTheme"
    >
        <Sun v-if="resolvedAppearance === 'dark'" class="h-4 w-4 text-orange-400" />
        <Moon v-else class="h-4 w-4 text-slate-700" />
    </button>
</template>
