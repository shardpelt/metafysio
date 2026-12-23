<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/practice/audit';
import { show } from '@/routes/practice/appointments';
import type { AuditLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Log', href: index() }] },
});

defineProps<{
    /** Only what is about this one. */
    appointment: string | null;
    lines: {
        data: AuditLine[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();

const subjects = { appointments: 'appointment', messages: 'message' } as const;

/** "/practice/time-off/1?x=2" is the page "time off". */
const page = (address: string) =>
    address.split(/[/?]/)[2]?.replaceAll('-', ' ') || 'today';
</script>

<template>
    <Head title="Log" />

    <div class="max-w-3xl px-4 py-6">
        <Heading
            title="Log"
            :description="
                appointment
                    ? 'Who opened or changed this appointment. The calendar shows it too, and is in the log of everything.'
                    : 'Who opened a page about people, and who changed something about them. Nobody can change it here.'
            "
        />

        <p v-if="appointment" class="mb-6 flex flex-wrap gap-x-6">
            <Link
                :href="show(appointment)"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >The appointment</Link
            >
            <Link
                :href="index()"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >The log of everything</Link
            >
        </p>

        <p v-if="lines.data.length === 0" class="text-muted-foreground">
            Nothing yet.
        </p>
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="line in lines.data"
                :key="line.id"
                class="flex flex-wrap items-center justify-between gap-x-6 px-4 py-1"
            >
                <p>
                    <span class="font-medium">{{
                        line.who ?? 'The booker, or the app'
                    }}</span>
                    {{ line.action }}
                    <Link
                        v-if="line.address"
                        :href="line.address"
                        class="inline-flex min-h-11 items-center underline underline-offset-4"
                        >{{ page(line.address) }}</Link
                    >
                    <template v-else-if="line.subject_type">
                        <Link
                            v-if="
                                line.subject_type === 'appointments' &&
                                line.subject_id
                            "
                            :href="show(line.subject_id)"
                            class="inline-flex min-h-11 items-center underline underline-offset-4"
                            >an appointment</Link
                        >
                        <span v-else class="inline-flex min-h-11 items-center"
                            >a {{ subjects[line.subject_type] }}</span
                        >
                        <template v-if="line.fields">
                            ({{ line.fields.join(', ').replaceAll('_', ' ') }})
                        </template>
                    </template>
                </p>
                <p class="text-sm text-muted-foreground tabular-nums">
                    {{ line.moment }}
                </p>
            </li>
        </ul>

        <div class="mt-6 flex gap-3">
            <Button
                v-if="lines.prev_page_url"
                as-child
                size="lg"
                variant="outline"
            >
                <Link :href="lines.prev_page_url">Newer</Link>
            </Button>
            <Button
                v-if="lines.next_page_url"
                as-child
                size="lg"
                variant="outline"
            >
                <Link :href="lines.next_page_url">Older</Link>
            </Button>
        </div>
    </div>
</template>
