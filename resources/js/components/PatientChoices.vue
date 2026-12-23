<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { update } from '@/routes/practice/appointments/patient';
import type { PatientLine } from '@/types';

/** Each can be made the patient of this appointment. */
defineProps<{
    appointment: string;
    /** "same" says what is the same as on the appointment. */
    patients: (PatientLine & { same?: string[] })[];
}>();
</script>

<template>
    <ul class="divide-y rounded-xl border bg-card">
        <li
            v-for="patient in patients"
            :key="patient.id"
            class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-3"
        >
            <div>
                <p class="font-medium">{{ patient.name }}</p>
                <p class="text-sm text-muted-foreground">
                    {{ patient.born }}
                    <template v-if="patient.same">
                        · same {{ patient.same.join(', ') }}
                    </template>
                </p>
            </div>
            <Form v-bind="update.form(appointment)" v-slot="{ processing }">
                <input type="hidden" name="patient" :value="patient.id" />
                <Button
                    size="lg"
                    variant="outline"
                    :disabled="processing"
                    :aria-label="`This is ${patient.name}`"
                    >This is them</Button
                >
            </Form>
        </li>
    </ul>
</template>
