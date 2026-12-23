<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import AppointmentLines from '@/components/AppointmentLines.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { episodeTitle, episodeVisits, regionNames } from '@/lib/dossier';
import { destroy, edit } from '@/routes/practice/episodes';
import { index, show } from '@/routes/practice/patients';
import type { AppointmentLine, EpisodeLine, PatientLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Patients', href: index() }] },
});

defineProps<{
    patient: PatientLine;
    episode: EpisodeLine & {
        diagnosis: string | null;
        referral: string | null;
    };
    appointments: AppointmentLine[];
}>();
</script>

<template>
    <Head title="Episode" />

    <div class="max-w-2xl px-4 py-6">
        <Heading
            :title="episodeTitle(episode)"
            :description="regionNames[episode.region]"
        />

        <dl
            class="grid grid-cols-[auto_1fr] items-center gap-x-6 gap-y-2 rounded-xl border bg-card p-5"
        >
            <dt class="text-muted-foreground">Patient</dt>
            <dd>
                <Link
                    :href="show(patient.id)"
                    class="inline-flex min-h-11 items-center underline underline-offset-4"
                    >{{ patient.name }}, {{ patient.born }}</Link
                >
            </dd>
            <dt class="text-muted-foreground">From</dt>
            <dd>
                {{ episode.opened
                }}{{
                    episode.closed ? `, closed on ${episode.closed}` : ', open'
                }}
            </dd>
            <dt class="text-muted-foreground">Came</dt>
            <dd>{{ episodeVisits(episode) }}</dd>
            <template v-if="episode.diagnosis">
                <dt class="self-start text-muted-foreground">Diagnosis</dt>
                <dd class="break-words whitespace-pre-line">
                    {{ episode.diagnosis }}
                </dd>
            </template>
            <template v-if="episode.referral">
                <dt class="text-muted-foreground">Referred by</dt>
                <dd>{{ episode.referral }}</dd>
            </template>
        </dl>

        <div class="mt-6 flex flex-wrap gap-3">
            <Button as-child size="lg" variant="outline">
                <Link :href="edit(episode.id)">Edit or close</Link>
            </Button>
            <Form
                v-if="appointments.length === 0"
                v-bind="destroy.form(episode.id)"
                v-slot="{ processing }"
            >
                <Button size="lg" variant="outline" :disabled="processing"
                    >Remove</Button
                >
            </Form>
        </div>

        <AppointmentLines :appointments="appointments" />
    </div>
</template>
