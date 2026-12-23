<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { show } from '@/routes/practice/patients';
import type { PatientLine } from '@/types';

/** Each opens the page of that patient. */
defineProps<{ patients: PatientLine[] }>();
</script>

<template>
    <ul class="divide-y rounded-xl border bg-card">
        <li v-for="patient in patients" :key="patient.id">
            <Link
                :href="show(patient.id)"
                class="flex min-h-14 flex-wrap items-center justify-between gap-x-6 px-4 py-2"
            >
                <span class="font-medium">{{ patient.name }}</span>
                <span class="text-sm text-muted-foreground tabular-nums">{{
                    patient.born
                }}</span>
            </Link>
        </li>
    </ul>
</template>
