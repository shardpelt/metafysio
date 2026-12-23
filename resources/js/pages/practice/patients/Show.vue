<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import AppointmentStatusBadge from '@/components/AppointmentStatusBadge.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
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
import {
    create,
    show as appointmentPage,
} from '@/routes/practice/appointments';
import { index as audit } from '@/routes/practice/audit';
import { destroy, edit, index } from '@/routes/practice/patients';
import type { AppointmentStatus, PatientLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Patients', href: index() }] },
});

const { appointments } = defineProps<{
    patient: PatientLine & {
        age: number;
        phone: string | null;
        email: string | null;
        guardian_name: string | null;
        guardian_phone: string | null;
    };
    /** The latest first. */
    appointments: {
        id: string;
        moment: string;
        service: string;
        practitioner: string;
        status: AppointmentStatus;
        /** Whether a questionnaire was filled in for it. */
        intake: boolean;
        ahead: boolean;
    }[];
}>();

const isBoss = usePage().props.auth.can.staff;

const lists = [
    {
        title: 'Coming',
        appointments: appointments.filter(({ ahead }) => ahead).reverse(),
    },
    {
        title: 'Visits',
        appointments: appointments.filter(({ ahead }) => !ahead),
    },
].filter((list) => list.appointments.length > 0);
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
            <Dialog v-if="appointments.length === 0">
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

        <section v-for="list in lists" :key="list.title" class="mt-10">
            <h2 class="mb-3 font-semibold">{{ list.title }}</h2>
            <ul class="divide-y rounded-xl border bg-card">
                <li
                    v-for="appointment in list.appointments"
                    :key="appointment.id"
                >
                    <Link
                        :href="appointmentPage(appointment.id)"
                        class="flex min-h-14 flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-2"
                    >
                        <span class="font-medium tabular-nums">{{
                            appointment.moment
                        }}</span>
                        <span
                            class="flex flex-wrap items-center gap-3 text-sm text-muted-foreground"
                        >
                            <Badge v-if="appointment.intake" variant="outline"
                                >Questionnaire</Badge
                            >
                            {{ appointment.service }},
                            {{ appointment.practitioner }}
                            <AppointmentStatusBadge
                                :status="appointment.status"
                            />
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <p v-if="isBoss" class="mt-6">
            <Link
                :href="audit({ query: { patient: patient.id } })"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >Who opened or changed this</Link
            >
        </p>
    </div>
</template>
