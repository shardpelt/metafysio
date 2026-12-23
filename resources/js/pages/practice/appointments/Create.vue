<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import DayAndTime from '@/components/DayAndTime.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PersonFields from '@/components/PersonFields.vue';
import PractitionerSelect from '@/components/PractitionerSelect.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { calendar } from '@/routes/practice';
import { store } from '@/routes/practice/appointments';
import type { Option, Person } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendar', href: calendar() }] },
});

const { proposal } = defineProps<{
    services: { id: string; name: string; minutes: number }[];
    practitioners: Option<number>[];
    practitioner: number;
    /** Of someone who was here before. With a date it is their next visit. */
    proposal:
        | (Person & {
              patient_id: string | null;
              episode_id: string | null;
              service_id: string | null;
              date: string | null;
              time: string | null;
          })
        | null;
}>();

const title = proposal?.date ? 'Next visit' : 'New appointment';
</script>

<template>
    <Head :title="title" />

    <div class="max-w-xl px-4 py-6">
        <Heading
            :title="title"
            description="Any time is possible, also outside the opening hours."
        />

        <Form
            v-bind="store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="service_id">Service</Label>
                <select
                    id="service_id"
                    name="service_id"
                    required
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                >
                    <option
                        v-for="service in services"
                        :key="service.id"
                        :value="service.id"
                        :selected="service.id === proposal?.service_id"
                    >
                        {{ service.name }}, {{ service.minutes }} min
                    </option>
                </select>
                <InputError :message="errors.service_id" />
            </div>

            <PractitionerSelect
                :practitioners="practitioners"
                :chosen="practitioner"
                :error="errors.practitioner"
            />

            <DayAndTime
                :date="proposal?.date ?? undefined"
                :time="proposal?.time ?? undefined"
                :errors="errors"
            />

            <input
                v-if="proposal?.patient_id"
                type="hidden"
                name="patient_id"
                :value="proposal.patient_id"
            />
            <input
                v-if="proposal?.episode_id"
                type="hidden"
                name="episode_id"
                :value="proposal.episode_id"
            />
            <PersonFields
                :person="proposal"
                required="phone"
                :errors="errors"
            />

            <Button size="lg" :disabled="processing"
                >Make the appointment</Button
            >
        </Form>
    </div>
</template>
