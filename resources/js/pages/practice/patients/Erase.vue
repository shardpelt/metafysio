<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import AppointmentLines from '@/components/AppointmentLines.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as messagesIndex } from '@/routes/practice/messages';
import {
    exportMethod as exportFile,
    index,
    show,
} from '@/routes/practice/patients';
import { store } from '@/routes/practice/patients/erasure';
import type { AppointmentLine, PatientLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Patients', href: index() }] },
});

defineProps<{
    patient: PatientLine;
    count: { appointments: number; episodes: number };
    /** What is booked and still has to be cancelled, or was cancelled while the email about it still waits. */
    coming: AppointmentLine[];
    /** Cancelled, and the email about it never arrived. */
    toCall: AppointmentLine[];
    /** Booked with the same details and never linked, so they would stay. */
    unlinked: AppointmentLine[];
    /** How many in Messages came from their email address or phone. */
    messages: number;
}>();
</script>

<template>
    <Head title="Erase a dossier" />

    <div class="max-w-2xl px-4 py-6">
        <Heading
            title="Erase the whole dossier"
            :description="`${patient.name}, ${patient.born}`"
        />

        <div class="space-y-3">
            <p>
                Everything about this patient is removed for good: their
                details, {{ count.appointments }}
                {{ count.appointments === 1 ? 'appointment' : 'appointments' }}
                and {{ count.episodes }}
                {{ count.episodes === 1 ? 'episode' : 'episodes' }}, with all
                that was answered and written. Nobody can bring it back.
            </p>
            <p>
                Do this only when the patient asks for it. The law gives three
                months, and lets you refuse when someone else has a considerable
                interest in the dossier. Otherwise you have to keep it for ten
                years.
            </p>
            <p>
                <a
                    :href="exportFile.url(patient.id)"
                    class="inline-flex min-h-11 items-center underline underline-offset-4"
                    >Download a copy for the patient first</a
                >
            </p>
        </div>

        <template v-if="unlinked.length > 0">
            <p class="mt-10 rounded-xl border bg-card p-5">
                These appointments were booked with the same details, and are
                not linked to this patient. They stay. If they are of this
                patient, open each one and link it first.
            </p>
            <AppointmentLines :appointments="unlinked" />
        </template>

        <p v-if="messages > 0" class="mt-10 rounded-xl border bg-card p-5">
            {{ messages }}
            {{ messages === 1 ? 'message' : 'messages' }} came from the same
            email address or phone. Remove what is theirs in
            <Link
                :href="messagesIndex()"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >Messages</Link
            >
            too.
        </p>

        <template v-if="toCall.length > 0">
            <p class="mt-10 rounded-xl border bg-card p-5 font-medium">
                This is cancelled, but the email about it didn’t arrive. Call
                this patient before you erase.
            </p>
            <AppointmentLines :appointments="toCall" />
        </template>

        <template v-if="coming.length > 0">
            <p
                v-if="coming.some(({ status }) => status === 'cancelled')"
                class="mt-10 rounded-xl border bg-card p-5 font-medium"
            >
                The email that an appointment is cancelled hasn’t left yet. Wait
                for it, so that this patient hears about it, and load this page
                again in a few minutes.
            </p>
            <p
                v-if="coming.some(({ status }) => status !== 'cancelled')"
                class="mt-10 rounded-xl border bg-card p-5 font-medium"
            >
                This patient still has an appointment coming. Cancel it first,
                so that they hear about it.
            </p>
            <AppointmentLines :appointments="coming" />
        </template>
        <Form
            v-else
            v-bind="store.form(patient.id)"
            class="mt-10 space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Type the name of the patient</Label>
                <Input id="name" name="name" required autocomplete="off" />
                <InputError :message="errors.name" />
            </div>
            <div class="flex flex-wrap gap-3">
                <Button size="lg" variant="destructive" :disabled="processing"
                    >Erase everything</Button
                >
                <Button as-child size="lg" variant="secondary">
                    <Link :href="show(patient.id)">Keep it</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
