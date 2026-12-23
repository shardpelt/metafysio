<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import AppointmentLines from '@/components/AppointmentLines.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { episodeTitle, episodeVisits } from '@/lib/dossier';
import { create } from '@/routes/practice/appointments';
import { index as audit } from '@/routes/practice/audit';
import { show as episodePage } from '@/routes/practice/episodes';
import {
    destroy,
    edit,
    exportMethod as exportFile,
    index,
} from '@/routes/practice/patients';
import { create as erase } from '@/routes/practice/patients/erasure';
import { create as open } from '@/routes/practice/patients/episodes';
import type { AppointmentLine, EpisodeLine, PatientLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Patients', href: index() }] },
});

defineProps<{
    patient: PatientLine & {
        age: number;
        phone: string | null;
        email: string | null;
        guardian_name: string | null;
        guardian_phone: string | null;
    };
    episodes: EpisodeLine[];
    appointments: AppointmentLine[];
}>();

const isBoss = usePage().props.auth.can.staff;
</script>

<template>
    <Head title="Patient" />

    <div class="max-w-2xl px-4 py-6">
        <Heading
            :title="patient.name"
            :description="`${patient.born}, ${patient.age} years old`"
        />

        <dl
            v-if="patient.phone || patient.email || patient.guardian_name"
            class="grid grid-cols-[auto_1fr] items-center gap-x-6 gap-y-2 rounded-xl border bg-card p-5"
        >
            <template v-if="patient.phone">
                <dt class="text-muted-foreground">Phone</dt>
                <dd>
                    <a
                        :href="`tel:${patient.phone}`"
                        class="inline-flex min-h-11 items-center underline underline-offset-4"
                        >{{ patient.phone }}</a
                    >
                </dd>
            </template>
            <template v-if="patient.email">
                <dt class="text-muted-foreground">Email</dt>
                <dd>
                    <a
                        :href="`mailto:${patient.email}`"
                        class="inline-flex min-h-11 items-center break-all underline underline-offset-4"
                        >{{ patient.email }}</a
                    >
                </dd>
            </template>
            <template v-if="patient.guardian_name">
                <dt class="text-muted-foreground">Parent or guardian</dt>
                <dd>
                    {{ patient.guardian_name }}
                    <a
                        v-if="patient.guardian_phone"
                        :href="`tel:${patient.guardian_phone}`"
                        class="inline-flex min-h-11 items-center underline underline-offset-4"
                        >{{ patient.guardian_phone }}</a
                    >
                </dd>
            </template>
        </dl>

        <div class="mt-6 flex flex-wrap gap-3">
            <Button as-child size="lg">
                <Link :href="create({ query: { patient: patient.id } })"
                    >New appointment</Link
                >
            </Button>
            <Button as-child size="lg" variant="outline">
                <Link :href="edit(patient.id)">Edit</Link>
            </Button>
            <Dialog v-if="appointments.length === 0 && episodes.length === 0">
                <DialogTrigger as-child>
                    <Button size="lg" variant="outline">Remove</Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogTitle>Remove this patient?</DialogTitle>
                    <DialogDescription>
                        {{ patient.name }} has no appointments here. You can’t
                        undo it.
                    </DialogDescription>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button size="lg" variant="secondary"
                                >Keep it</Button
                            >
                        </DialogClose>
                        <Form
                            v-bind="destroy.form(patient.id)"
                            v-slot="{ processing }"
                        >
                            <Button
                                size="lg"
                                variant="destructive"
                                class="w-full"
                                :disabled="processing"
                                >Remove the patient</Button
                            >
                        </Form>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>

        <section class="mt-10">
            <div class="mb-3 flex items-center justify-between gap-4">
                <h2 class="font-semibold">Episodes</h2>
                <Button as-child size="lg" variant="outline">
                    <Link :href="open(patient.id)">New episode</Link>
                </Button>
            </div>
            <p v-if="episodes.length === 0" class="text-muted-foreground">
                None yet. One is a course of treatment for one complaint.
            </p>
            <ul v-else class="divide-y rounded-xl border bg-card">
                <li v-for="episode in episodes" :key="episode.id">
                    <Link
                        :href="episodePage(episode.id)"
                        class="flex min-h-14 flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-2"
                    >
                        <span class="font-medium">{{
                            episodeTitle(episode)
                        }}</span>
                        <span class="text-sm text-muted-foreground">
                            {{ episode.opened }} to
                            {{ episode.closed ?? 'now' }} ·
                            {{ episodeVisits(episode) }}
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <AppointmentLines :appointments="appointments" />

        <p class="mt-6 flex flex-wrap gap-x-6">
            <!-- A file, not a page: Inertia can't open it. -->
            <a
                :href="exportFile.url(patient.id)"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >Download the whole dossier</a
            >
            <Link
                v-if="isBoss"
                :href="audit({ query: { patient: patient.id } })"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >Who opened or changed this</Link
            >
            <Link
                v-if="isBoss"
                :href="erase(patient.id)"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >Erase the whole dossier</Link
            >
        </p>
    </div>
</template>
