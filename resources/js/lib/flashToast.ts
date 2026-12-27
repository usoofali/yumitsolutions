import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

type FlashProps = {
    success?: string | null;
    error?: string | null;
    toast?: FlashToast;
};

const DEFAULT_TOAST_DURATION = 4000;

function showToast(type: FlashToast['type'], message: string, duration = DEFAULT_TOAST_DURATION): void {
    const id = toast[type](message, { duration });

    if (typeof window !== 'undefined') {
        window.setTimeout(() => {
            toast.dismiss(id);
        }, duration + 500);
    }
}

export function initializeFlashToast(): void {
    // Inertia v3 native flash event (starter kit compatibility)
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash as FlashProps | undefined;
        const data = flash?.toast;

        if (data) {
            showToast(data.type, data.message);
        }
    });

    // Session flash messages shared via HandleInertiaRequests (success / error)
    router.on('success', (event) => {
        const flash = event.detail.page.props.flash as FlashProps | undefined;

        if (flash?.success) {
            showToast('success', flash.success);
        }

        if (flash?.error) {
            showToast('error', flash.error);
        }
    });

    // Validation error feedback
    router.on('error', (event) => {
        const errors = event.detail.errors as Record<string, string | undefined>;
        const firstMessage = Object.values(errors).find((msg) => Boolean(msg));

        if (firstMessage) {
            showToast('error', firstMessage);
        }
    });
}
