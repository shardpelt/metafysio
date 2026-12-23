import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { lock } from '@/lib/lock';

const messages: Record<number, string> = {
    403: 'This is not for your login.',
    404: 'This is not there any more. Load the page again to see what is.',
    409: 'This was changed in the meantime. Load the page again to see how it is now.',
    419: 'This page was open for too long. Copy what you typed, and load it again.',
    429: 'That was too often. Wait a minute and try again.',
    503: 'The app is being updated. What you typed is still here, so try again in a minute.',
};

// Longer than a message about something that went well: missing this one means losing work.
const options = { duration: 10_000 };

/**
 * When a request fails, a message says so and the page stays, with what was typed in it. Inertia itself would cover
 * it with the error in a frame, which is only of use to a developer: with Vite's development server it still does.
 */
export function initializeFailureToast(): void {
    router.on('httpException', ({ detail: { response } }) => {
        if (response.status === 423) {
            lock();

            return false;
        }

        if (import.meta.env.DEV || response.status < 400) {
            return;
        }

        toast.error(
            messages[response.status] ??
                'Something went wrong. What you typed is still here, so try again in a moment.',
            options,
        );

        return false;
    });

    router.on('networkError', () => {
        toast.error(
            'No connection. What you typed is still here, so try again when you are online.',
            options,
        );

        return false;
    });
}
