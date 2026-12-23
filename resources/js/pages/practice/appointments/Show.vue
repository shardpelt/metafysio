<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import AppointmentStatusBadge from '@/components/AppointmentStatusBadge.vue';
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
import { calendar } from '@/routes/practice';
import { create, edit } from '@/routes/practice/appointments';
import { edit as link } from '@/routes/practice/appointments/patient';
import { show } from '@/routes/practice/patients';
import { index as audit } from '@/routes/practice/audit';
import { update } from '@/routes/practice/appointments/status';
import type { AppointmentStatus, PatientLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendar', href: calendar() }] },
});

const { appointment, patient } = defineProps<{
    appointment: {
        id: string;
        date: string;
        moment: string;
        service: string;
        minutes: number;
        practitioner: string;
        price: string | null;
        status: AppointmentStatus;
        name: string;
        date_of_birth: string | null;
        phone: string | null;
        email: string | null;
        guardian_name: string | null;
        guardian_phone: string | null;
        /** To the practice's questions, in the language of the booker. */
        answers: { question: string; answer: string }[];
    };
    /** Empty until staff say who came. */
    patient: PatientLine | null;
    /** What it can become now. */
    next: AppointmentStatus[];
}>();

const isBoss = usePage().props.auth.can.staff;

const labels = {
    attended: 'Attended',
    missed: 'Missed',
    booked: 'Undo',
} as const;
</script>

<template>
    <Head title="Appointment" />

    <div class="max-w-2xl px-4 py-6">
        <Heading :title="appointment.name" :description="appointment.moment" />

        <div class="rounded-xl border bg-card p-5">
            <AppointmentStatusBadge :status="appointment.status" class="mb-3" />
            <dl class="grid grid-cols-[auto_1fr] items-center gap-x-6 gap-y-2">
                <dt class="text-muted-foreground">Service</dt>
                <dd>
                    {{ appointment.service }}, {{ appointment.minutes }} min
                    <template v-if="appointment.price !== null">
                        · AWG {{ appointment.price }}
                    </template>
                </dd>
                <dt class="text-muted-foreground">With</dt>
                <dd>{{ appointment.practitioner }}</dd>
                <template v-if="appointment.date_of_birth">
                    <dt class="text-muted-foreground">Date of birth</dt>
                    <dd>{{ appointment.date_of_birth }}</dd>
                </template>
                <template v-if="appointment.phone">
                    <dt class="text-muted-foreground">Phone</dt>
                    <dd>
                        <a
                            :href="`tel:${appointment.phone}`"
                            class="inline-flex min-h-11 items-center underline underline-offset-4"
                            >{{ appointment.phone }}</a
                        >
                    </dd>
                </template>
                <template v-if="appointment.email">
                    <dt class="text-muted-foreground">Email</dt>
                    <dd>
                        <a
                            :href="`mailto:${appointment.email}`"
                            class="inline-flex min-h-11 items-center break-all underline underline-offset-4"
                            >{{ appointment.email }}</a
                        >
                    </dd>
                </template>
                <template v-if="appointment.guardian_name">
                    <dt class="text-muted-foreground">Parent or guardian</dt>
                    <dd>
                        {{ appointment.guardian_name }}
                        <a
                            v-if="appointment.guardian_phone"
                            :href="`tel:${appointment.guardian_phone}`"
                            class="inline-flex min-h-11 items-center underline underline-offset-4"
                            >{{ appointment.guardian_phone }}</a
                        >
                    </dd>
                </template>
            </dl>
            <dl
                v-if="appointment.answers.length > 0"
                class="mt-4 space-y-3 border-t pt-4"
            >
                <div
                    v-for="({ question, answer }, i) in appointment.answers"
                    :key="i"
                >
                    <dt class="text-muted-foreground">{{ question }}</dt>
                    <dd class="break-words whitespace-pre-line">
                        {{ answer }}
                    </dd>
                </div>
            </dl>
        </div>

        <div
            v-if="patient || appointment.status !== 'cancelled'"
            class="mt-4 flex flex-wrap items-center justify-between gap-x-6 gap-y-2 rounded-xl border bg-card px-5 py-3"
        >
            <p v-if="patient">
                Patient:
                <Link
                    :href="show(patient.id)"
                    class="inline-flex min-h-11 items-center font-medium underline underline-offset-4"
                    >{{ patient.name }}, {{ patient.born }}</Link
                >
            </p>
            <p v-else>Not linked to a patient yet.</p>
            <Button as-child size="lg" variant="outline">
                <Link :href="link(appointment.id)">{{
                    patient ? 'Someone else' : 'Link a patient'
                }}</Link>
            </Button>
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <template v-for="status in next" :key="status">
                <Form
                    v-if="status !== 'cancelled'"
                    v-bind="update.form(appointment.id)"
                    v-slot="{ processing }"
                >
                    <input type="hidden" name="status" :value="status" />
                    <Button
                        size="lg"
                        :variant="status === 'attended' ? 'default' : 'outline'"
                        :disabled="processing"
                        >{{ labels[status] }}</Button
                    >
                </Form>
            </template>
            <Button as-child size="lg" variant="outline">
                <Link :href="create({ query: { from: appointment.id } })"
                    >Next visit</Link
                >
            </Button>
            <Button
                v-if="appointment.status === 'booked'"
                as-child
                size="lg"
                variant="outline"
            >
                <Link :href="edit(appointment.id)">Move</Link>
            </Button>
            <Dialog v-if="next.includes('cancelled')">
                <DialogTrigger as-child>
                    <Button size="lg" variant="outline">Cancel</Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogTitle>Cancel this appointment?</DialogTitle>
                    <DialogDescription>
                        Someone else can take the time then, and you can’t undo
                        it.
                        <template v-if="appointment.email">
                            {{ appointment.name }} gets an email, unless the
                            time has already passed.
                        </template>
                        <template v-else>
                            There is no email address, so call them yourself.
                        </template>
                    </DialogDescription>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button size="lg" variant="secondary"
                                >Keep it</Button
                            >
                        </DialogClose>
                        <Form
                            v-bind="update.form(appointment.id)"
                            v-slot="{ processing }"
                        >
                            <input
                                type="hidden"
                                name="status"
                                value="cancelled"
                            />
                            <Button
                                size="lg"
                                variant="destructive"
                                class="w-full"
                                :disabled="processing"
                                >Cancel the appointment</Button
                            >
                        </Form>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>

        <p class="mt-6 flex flex-wrap gap-x-6">
            <Link
                :href="calendar({ query: { date: appointment.date } })"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >Show in the calendar</Link
            >
            <Link
                v-if="isBoss"
                :href="audit({ query: { appointment: appointment.id } })"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >Who opened or changed it</Link
            >
        </p>
    </div>
</template>
