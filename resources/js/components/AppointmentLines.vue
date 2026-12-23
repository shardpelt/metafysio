<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppointmentStatusBadge from '@/components/AppointmentStatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { show } from '@/routes/practice/appointments';
import type { AppointmentLine } from '@/types';

/** The appointments of one patient: what is coming, and what was. */
const { appointments } = defineProps<{
    /** The latest first. */
    appointments: AppointmentLine[];
}>();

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
    <section v-for="list in lists" :key="list.title" class="mt-10">
        <h2 class="mb-3 font-semibold">{{ list.title }}</h2>
        <ul class="divide-y rounded-xl border bg-card">
            <li v-for="appointment in list.appointments" :key="appointment.id">
                <Link
                    :href="show(appointment.id)"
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
                        <AppointmentStatusBadge :status="appointment.status" />
                    </span>
                </Link>
            </li>
        </ul>
    </section>
</template>
