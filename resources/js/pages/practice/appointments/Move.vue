<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import DayAndTime from '@/components/DayAndTime.vue';
import Heading from '@/components/Heading.vue';
import PractitionerSelect from '@/components/PractitionerSelect.vue';
import { Button } from '@/components/ui/button';
import { calendar } from '@/routes/practice';
import { update } from '@/routes/practice/appointments';
import type { Option } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendar', href: calendar() }] },
});

defineProps<{
    id: string;
    /** Which version of the appointment this page shows. */
    seen: number;
    person: string;
    moment: string;
    date: string;
    time: string;
    practitioner: number;
    practitioners: Option<number>[];
}>();
</script>

<template>
    <Head title="Move appointment" />

    <div class="max-w-xl px-4 py-6">
        <Heading :title="`Move ${person}`" :description="`Now ${moment}`" />

        <Form
            v-bind="update.form(id)"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <input type="hidden" name="seen" :value="seen" />
            <PractitionerSelect
                :practitioners="practitioners"
                :chosen="practitioner"
                :error="errors.practitioner"
            />
            <DayAndTime :date="date" :time="time" :errors="errors" />
            <Button size="lg" :disabled="processing">Move</Button>
        </Form>
    </div>
</template>
