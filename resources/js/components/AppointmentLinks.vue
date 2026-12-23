<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { show } from '@/routes/practice/appointments';
import type { AppointmentLink } from '@/types';

/** Appointments that someone has to look at. */
defineProps<{ appointments: AppointmentLink[] }>();
</script>

<template>
    <Link
        v-for="appointment in appointments"
        :key="appointment.id"
        :href="show(appointment.id)"
        class="flex min-h-11 items-center text-sm underline underline-offset-4"
        >{{ appointment.moment }}: {{ appointment.name }}</Link
    >
</template>
