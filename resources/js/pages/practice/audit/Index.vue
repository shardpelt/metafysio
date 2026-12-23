<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/practice/audit';
import { show as appointmentPage } from '@/routes/practice/appointments';
import { show as episodePage } from '@/routes/practice/episodes';
import { show as patientPage } from '@/routes/practice/patients';
import { edit as staffPage } from '@/routes/practice/staff';
import type { AuditLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Log', href: index() }] },
});

const { appointment, patient } = defineProps<{
    /** Only what is about this one. */
    appointment: string | null;
    patient: string | null;
    lines: {
        data: AuditLine[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();

const subjects = {
    appointments: 'an appointment',
    episodes: 'an episode',
    intakes: 'a filled-in questionnaire',
    messages: 'a message',
    patients: 'a patient',
    users: 'a login',
} as const;

/** The others have no page of their own. */
const pages = {
    appointments: appointmentPage,
    episodes: episodePage,
    patients: patientPage,
    users: (id: string) => staffPage(Number(id)),
};

const about = appointment
    ? { name: 'appointment', page: appointmentPage(appointment) }
    : patient
      ? { name: 'patient', page: patientPage(patient) }
      : null;

/** "/practice/patients/01a2…/export?x=2" is "patients, export": what was opened, and not whose it was. */
const page = (address: string) =>
    address
        .split('?')[0]
        .split('/')
        .slice(2)
        .filter((part) => !/\d/.test(part))
        .join(', ')
        .replaceAll('-', ' ') || 'today';

/** The export is a file with a whole dossier. Its line leads to the patient, not to another copy. */
const link = (address: string) => address.replace(/\/export$/, '');
</script>

<template>
    <Head title="Log" />

    <div class="max-w-3xl px-4 py-6">
        <Heading
            title="Log"
            :description="
                about
                    ? `Who opened or changed this ${about.name}. Lists show it too, and are in the log of everything.`
                    : 'Who opened a page about people, and who changed something about them. Nobody can change it here.'
            "
        />

        <p v-if="about" class="mb-6 flex flex-wrap gap-x-6">
            <Link
                :href="about.page"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >The {{ about.name }}</Link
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
                        :href="link(line.address)"
                        class="inline-flex min-h-11 items-center underline underline-offset-4"
                        >{{ page(line.address) }}</Link
                    >
                    <template v-else-if="line.subject_type">
                        <Link
                            v-if="
                                line.subject_type in pages &&
                                line.subject_id &&
                                line.action !== 'removed'
                            "
                            :href="
                                pages[line.subject_type as keyof typeof pages](
                                    line.subject_id,
                                )
                            "
                            class="inline-flex min-h-11 items-center underline underline-offset-4"
                            >{{ subjects[line.subject_type] }}</Link
                        >
                        <span
                            v-else
                            class="inline-flex min-h-11 items-center"
                            >{{ subjects[line.subject_type] }}</span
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
