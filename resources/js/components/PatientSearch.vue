<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { ref } from 'vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { search } from '@/routes/practice/patients';
import type { PatientLine } from '@/types';

/** Finds patients while you type. What to do with one is up to the page; without words it shows what the page puts in "empty". */
const form = useHttp<{ words: string }, PatientLine[]>({ words: '' });
const found = ref<PatientLine[] | null>(null);
const failed = ref(false);

watchDebounced(
    () => form.words.trim(),
    (words) => {
        failed.value = false;

        if (words.length < 2) {
            found.value = null;

            return;
        }

        const typed = () => form.words.trim() === words;

        form.post(search.url(), {
            // An answer to what was typed before is late, and is about other people.
            onSuccess: (patients) => {
                if (typed()) {
                    found.value = patients;
                }
            },
            onError: () => {
                failed.value = typed();
            },
            onHttpException: () => {
                failed.value = typed();
            },
            onNetworkError: () => {
                failed.value = typed();
            },
        }).catch(() => {});
    },
    { debounce: 200 },
);
</script>

<template>
    <div>
        <Label for="patient-search">Name or phone</Label>
        <Input
            id="patient-search"
            v-model="form.words"
            type="search"
            maxlength="100"
            autocomplete="off"
            class="mt-2"
        />

        <div class="mt-4" aria-live="polite">
            <p v-if="failed" class="text-destructive">
                Searching didn’t work. Try again in a moment.
            </p>
            <template v-else-if="found">
                <p v-if="found.length === 0" class="text-muted-foreground">
                    Nobody found.
                </p>
                <template v-else>
                    <slot :patients="found" />
                    <p
                        v-if="found.length === 20"
                        class="mt-2 text-sm text-muted-foreground"
                    >
                        These are the first 20. Type more of the name.
                    </p>
                </template>
            </template>
            <slot v-else name="empty" />
        </div>
    </div>
</template>
