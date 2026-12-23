<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import PatientChoices from '@/components/PatientChoices.vue';
import PatientSearch from '@/components/PatientSearch.vue';
import { Button } from '@/components/ui/button';
import { calendar } from '@/routes/practice';
import { create } from '@/routes/practice/patients';
import type { PatientLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendar', href: calendar() }] },
});

defineProps<{
    appointment: {
        id: string;
        name: string;
        moment: string;
        born: string | null;
    };
    /** Patients who look like whoever this was booked for. */
    likely: (PatientLine & { same: string[] })[];
}>();
</script>

<template>
    <Head title="Link a patient" />

    <div class="max-w-2xl px-4 py-6">
        <Heading
            title="Who is this?"
            :description="`Booked for ${appointment.name}${appointment.born ? `, born ${appointment.born}` : ''}, on ${appointment.moment}. Ask before you link: anyone can type anyone’s name.`"
        />

        <Button as-child size="lg" class="mb-8">
            <Link :href="create({ query: { appointment: appointment.id } })"
                >New here: add as a patient</Link
            >
        </Button>

        <PatientSearch>
            <template #default="{ patients }">
                <PatientChoices
                    :appointment="appointment.id"
                    :patients="patients"
                />
            </template>
            <template v-if="likely.length > 0" #empty>
                <h2 class="mb-3 font-semibold">Maybe one of these</h2>
                <PatientChoices
                    :appointment="appointment.id"
                    :patients="likely"
                />
            </template>
        </PatientSearch>
    </div>
</template>
