<script setup lang="ts">
import { Link, useHttp, usePage } from '@inertiajs/vue3';
import { useEventListener, useIntervalFn } from '@vueuse/core';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { lock, locked } from '@/lib/lock';
import { logout, stillHere } from '@/routes';
import { store } from '@/routes/password/confirm';

/**
 * Covers the page when nobody touched the tablet for some minutes. The page stays underneath, so what was typed is
 * still there afterwards. The server locks by itself (LockWhenLeftAlone), counting from the last request.
 */
const page = usePage();
const limit = page.props.lockMinutes * 60_000;

let touched = Date.now();
let told = touched;

const presence = useHttp();
// Not a <Form>: that would leave the page, and with it what was typed.
const form = useHttp({ password: '' });

const tooLong =
    'You were away too long to unlock it here. Load the page again to log in.';
const failures: Record<number, string> = {
    401: tooLong,
    419: tooLong,
    429: 'That was too often. Wait a minute and try again.',
    500: 'Something went wrong. Try again in a moment.',
};

function check() {
    // A tablet that slept has not counted, so look at the clock.
    if (Date.now() - touched >= limit) {
        lock();
    }
}

function touch() {
    check();

    if (locked.value) {
        return;
    }

    touched = Date.now();

    if (touched - told >= 60_000) {
        told = touched;
        presence
            .post(stillHere.url(), {
                onHttpException: ({ status }) => {
                    if (status === 423) {
                        lock();
                    }
                },
            })
            // Without a connection the next request says what is wrong.
            .catch(() => {});
    }
}

useEventListener(
    document,
    ['pointerdown', 'keydown', 'wheel', 'scroll'],
    touch,
    { capture: true, passive: true },
);
useEventListener(document, 'visibilitychange', check);
useIntervalFn(check, 5_000);

function unlock() {
    touched = told = Date.now();
    form.reset();
    form.clearErrors();
    locked.value = false;
}

function submit() {
    form.post(store.url(), {
        onSuccess: unlock,
        onError: () => {
            form.reset();
        },
        onNetworkError: () => {
            form.setError('password', 'No connection. Try again in a moment.');
        },
        onHttpException: ({ status }) => {
            form.setError('password', failures[status] ?? failures[500]);
        },
    }).catch(() => {});
}
</script>

<template>
    <Dialog :open="locked">
        <DialogContent
            :show-close-button="false"
            class="top-0 left-0 h-dvh max-w-none translate-x-0 translate-y-0 content-center justify-items-center overflow-y-auto rounded-none border-0 data-[state=open]:animate-none sm:max-w-none"
            @escape-key-down.prevent
            @interact-outside.prevent
        >
            <div class="w-full max-w-sm">
                <DialogTitle class="text-xl">Locked</DialogTitle>
                <DialogDescription class="mt-2 mb-6">
                    Nobody touched this for
                    {{ page.props.lockMinutes }} minutes. Unlock it as
                    {{ page.props.auth.user.name }}, and what you were doing is
                    still here.
                </DialogDescription>

                <PasskeyVerify
                    :routes="{
                        options: confirmOptions(),
                        submit: confirmStore(),
                    }"
                    label="Unlock with passkey"
                    loading-label="Unlocking..."
                    separator="Or with your password"
                    @success="unlock"
                />

                <form class="grid gap-2" @submit.prevent="submit">
                    <Label for="unlock">Password</Label>
                    <PasswordInput
                        id="unlock"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                    />
                    <InputError :message="form.errors.password" />
                    <Button class="mt-2" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        Unlock
                    </Button>
                </form>

                <Link
                    :href="logout()"
                    as="button"
                    class="mt-4 min-h-11 w-full cursor-pointer text-sm underline underline-offset-4"
                    @success="locked = false"
                >
                    Not you? Log out
                </Link>
            </div>
        </DialogContent>
    </Dialog>
</template>
