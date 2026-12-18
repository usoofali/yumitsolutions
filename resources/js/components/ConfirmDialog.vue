<script setup lang="ts">
import { AlertTriangle } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title?: string;
        description?: string;
        confirmLabel?: string;
        cancelLabel?: string;
        variant?: 'destructive' | 'default';
        processing?: boolean;
    }>(),
    {
        title: 'Are you sure?',
        description: 'This action cannot be undone.',
        confirmLabel: 'Confirm',
        cancelLabel: 'Cancel',
        variant: 'destructive',
        processing: false,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm'): void;
}>();

const close = () => {
    if (!props.processing) {
        emit('update:open', false);
    }
};

const handleConfirm = () => {
    emit('confirm');
};
</script>

<template>
    <Dialog :open="open" @update:open="(val) => emit('update:open', val)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                        :class="
                            variant === 'destructive'
                                ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400'
                                : 'bg-orange-500/10 text-orange-600 dark:text-orange-400'
                        "
                    >
                        <AlertTriangle class="h-5 w-5" />
                    </div>
                    <div class="space-y-1">
                        <DialogTitle>{{ title }}</DialogTitle>
                        <DialogDescription>{{ description }}</DialogDescription>
                    </div>
                </div>
            </DialogHeader>
            <DialogFooter class="gap-2 sm:justify-end">
                <Button type="button" variant="outline" :disabled="processing" @click="close">
                    {{ cancelLabel }}
                </Button>
                <Button
                    type="button"
                    :variant="variant === 'destructive' ? 'destructive' : 'default'"
                    :disabled="processing"
                    @click="handleConfirm"
                >
                    {{ confirmLabel }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
