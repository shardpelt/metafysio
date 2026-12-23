<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppointmentStatusBadge from '@/components/AppointmentStatusBadge.vue';
import Heading from '@/components/Heading.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { episodeTitle, episodeVisits } from '@/lib/dossier';
import { today } from '@/routes/practice';
import { create, show } from '@/routes/practice/appointments';
import { show as episodePage } from '@/routes/practice/episodes';
import { index as messagesPage } from '@/routes/practice/messages';
import { show as patientPage } from '@/routes/practice/patients';
import type { CalendarAppointment, EpisodeLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Today', href: today() }] },
});

defineProps<{
    date: string;
    appointments: CalendarAppointment[];
    /** Who is being treated now, or comes next today. */
    next: {
        id: string;
        time: string;
        now: boolean;
        name: string;
        service: string;
        /** The id of the patient, when staff linked one. */
        patient: string | null;
        episode: EpisodeLine | null;
        /** Whether the questionnaire was filled in. */
        intake: boolean;
    } | null;
    /** How many wait for an answer. */
    messages: number;
    toCall: {
        id: string;
        moment: string;
        cancelled: boolean;
        name: string;
        phone: string | null;
    }[];
}>();
</script>

<template>
    <Head title="Today" />

    <div class="px-4 py-6">
        <Alert
            v-if="toCall.length"
            variant="destructive"
            class="mb-8 max-w-2xl"
        >
            <AlertTitle>
                These people did not get our last email. Please call them.
            </AlertTitle>
            <AlertDescription>
                <ul>
                    <li
                        v-for="appointment in toCall"
                        :key="appointment.id"
                        class="flex flex-wrap items-center gap-x-3"
                    >
                        <span>
                            {{ appointment.moment
                            }}{{ appointment.cancelled ? ' (cancelled)' : '' }}:
                            {{ appointment.name }}
                        </span>
                        <a
                            v-if="appointment.phone"
                            :href="`tel:${appointment.phone}`"
                            class="flex min-h-11 items-center underline underline-offset-4"
                        >
                            {{ appointment.phone }}
                        </a>
                    </li>
                </ul>
            </AlertDescription>
        </Alert>

        <Link
            v-if="messages"
            :href="messagesPage()"
            class="mb-8 flex min-h-14 max-w-2xl items-center rounded-xl border bg-card px-4 font-medium hover:bg-accent"
        >
            {{
                messages === 1
                    ? '1 message waits for an answer'
                    : `${messages} messages wait for an answer`
            }}
        </Link>

        <div class="flex items-start justify-between gap-4">
            <Heading
                :title="date"
                :description="
                    appointments.length ? undefined : 'No appointments today.'
                "
            />
            <Button as-child size="lg">
                <Link :href="create()">New appointment</Link>
            </Button>
        </div>

        <section
            v-if="next"
            class="mb-8 max-w-2xl rounded-xl border-2 border-primary bg-card p-5"
        >
            <h2 class="text-sm text-muted-foreground">
                {{ next.now ? 'Now' : 'Next' }}, {{ next.time }}
            </h2>
            <p class="mt-1 text-2xl font-semibold">{{ next.name }}</p>
            <p class="mt-1 text-muted-foreground">
                {{ next.service
                }}{{
                    next.episode
                        ? ` · ${episodeTitle(next.episode)}, ${episodeVisits(next.episode)}`
                        : ''
                }}{{ next.intake ? ' · questionnaire filled in' : '' }}
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <Button as-child size="lg">
                    <Link :href="show(next.id)">Open the visit</Link>
                </Button>
                <Button
                    v-if="next.episode"
                    as-child
                    size="lg"
                    variant="outline"
                >
                    <Link :href="episodePage(next.episode.id)">Episode</Link>
                </Button>
                <Button
                    v-if="next.patient"
                    as-child
                    size="lg"
                    variant="outline"
                >
                    <Link :href="patientPage(next.patient)">Patient</Link>
                </Button>
            </div>
        </section>

        <ul
            v-if="appointments.length"
            class="max-w-2xl divide-y rounded-xl border bg-card"
        >
            <li v-for="appointment in appointments" :key="appointment.id">
                <Link
                    :href="show(appointment.id)"
                    class="flex min-h-14 items-center gap-4 px-4 py-3 hover:bg-accent"
                >
                    <span class="w-20 font-semibold">{{
                        appointment.time
                    }}</span>
                    <span class="flex-1">
                        <span class="block font-medium">{{
                            appointment.name
                        }}</span>
                        <span class="text-sm text-muted-foreground">
                            {{ appointment.service }},
                            {{ appointment.minutes }} min
                        </span>
                    </span>
                    <AppointmentStatusBadge :status="appointment.status" />
                </Link>
            </li>
        </ul>
    </div>
</template>
