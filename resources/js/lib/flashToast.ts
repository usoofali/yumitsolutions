import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

type FlashProps = {
    success?: string | null;
    error?: string | null;
    toast?: FlashToast;
};

export function initializeFlashToast(): void {
    // Inertia v3 native flash event (starter kit compatibility)
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash as FlashProps | undefined;
        const data = flash?.toast;

        if (data) {
            toast[data.type](data.message);
        }
    });

    // Session flash messages shared via HandleInertiaRequests (success / error)
    router.on('success', (event) => {
        const flash = event.detail.page.props.flash as FlashProps | undefined;

        if (flash?.success) {
            toast.success(flash.success);
        }

        if (flash?.error) {
            toast.error(flash.error);
        }
    });

    // Validation error feedback
    router.on('error', (event) => {
        const errors = event.detail.errors as Record<string, string | undefined>;
        const firstMessage = Object.values(errors).find((msg) => Boolean(msg));

        if (firstMessage) {
            toast.error(firstMessage);
        }
    });
}
