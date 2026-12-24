<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AnswerList from '@/components/AnswerList.vue';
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
import { Label } from '@/components/ui/label';
import { episodeTitle } from '@/lib/dossier';
import { calendar } from '@/routes/practice';
import { create, edit } from '@/routes/practice/appointments';
import { update as putIn } from '@/routes/practice/appointments/episode';
import { edit as link } from '@/routes/practice/appointments/patient';
import { show as episodePage } from '@/routes/practice/episodes';
import { show } from '@/routes/practice/patients';
import { create as open } from '@/routes/practice/patients/episodes';
import { index as audit } from '@/routes/practice/audit';
import { update } from '@/routes/practice/appointments/status';
import type { AppointmentStatus, EpisodeLine, PatientLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendar', href: calendar() }] },
});

type Answers = { question: string; answer: string }[];

const { appointment, patient } = defineProps<{
    appointment: {
        id: string;
        /** Which version of the appointment this page shows. */
        seen: number;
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
        answers: Answers;
    };
    /** Empty until staff say who came. */
    patient: PatientLine | null;
    /** Of that patient. */
    episodes: EpisodeLine[];
    /** The id of the one this visit is part of. */
    episode: string | null;
    /** The questionnaire, when it was filled in. */
    intake: { name: string; moment: string; answers: Answers } | null;
    /** It was sent and not filled in yet. */
    awaitsIntake: boolean;
    /** What it can become now. */
    next: AppointmentStatus[];
}>();

const isBoss = usePage().props.auth.can.staff;

/** The question before cancelling. */
const isAsking = ref(false);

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
            <AnswerList
                v-if="appointment.answers.length > 0"
                :answers="appointment.answers"
                class="mt-4 border-t pt-4"
            />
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

        <div
            v-if="patient"
            class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-3 rounded-xl border bg-card px-5 py-3"
        >
            <Form
                v-if="episodes.length > 0"
                v-bind="putIn.form(appointment.id)"
                :key="episode ?? ''"
                class="flex flex-wrap items-center gap-3"
                v-slot="{ submit, processing }"
            >
                <Label for="episode">Episode</Label>
                <select
                    id="episode"
                    name="episode"
                    :disabled="processing"
                    class="h-9 max-w-full rounded-md border border-input bg-transparent px-3 text-sm"
                    @change="submit()"
                >
                    <option value="">None yet</option>
                    <option
                        v-for="one in episodes"
                        :key="one.id"
                        :value="one.id"
                        :selected="one.id === episode"
                    >
                        {{ episodeTitle(one)
                        }}{{ one.closed ? ', closed' : '' }}
                    </option>
                </select>
            </Form>
            <p v-else>No episode yet.</p>
            <Link
                v-if="episode"
                :href="episodePage(episode)"
                class="inline-flex min-h-11 items-center underline underline-offset-4"
                >Open the episode</Link
            >
            <Button v-else as-child size="lg" variant="outline">
                <Link
                    :href="
                        open(patient.id, {
                            query: { appointment: appointment.id },
                        })
                    "
                    >New episode</Link
                >
            </Button>
        </div>

        <section v-if="intake" class="mt-4 rounded-xl border bg-card p-5">
            <h2 class="font-semibold">{{ intake.name }}</h2>
            <p class="mb-4 text-sm text-muted-foreground">
                Filled in on {{ intake.moment }}, before the visit.
            </p>
            <AnswerList :answers="intake.answers" />
        </section>
        <p v-else-if="awaitsIntake" class="mt-4 text-muted-foreground">
            The questionnaire isn’t filled in yet.
        </p>

        <div class="mt-6 flex flex-wrap gap-3">
            <template v-for="status in next" :key="status">
                <Form
                    v-if="status !== 'cancelled'"
                    v-bind="update.form(appointment.id)"
                    v-slot="{ processing }"
                >
                    <input type="hidden" name="status" :value="status" />
                    <input
                        type="hidden"
                        name="seen"
                        :value="appointment.seen"
                    />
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
            <Dialog v-if="next.includes('cancelled')" v-model:open="isAsking">
                <DialogTrigger as-child>
                    <Button size="lg" variant="outline">Cancel</Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogTitle>Cancel this appointment?</DialogTitle>
                    <DialogDescription>
                        It is on {{ appointment.moment }}. Someone else can take
                        the time then, and you can’t undo it.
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
                            @success="isAsking = false"
                        >
                            <input
                                type="hidden"
                                name="status"
                                value="cancelled"
                            />
                            <input
                                type="hidden"
                                name="seen"
                                :value="appointment.seen"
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
