<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import PersonFields from '@/components/PersonFields.vue';
import { Button } from '@/components/ui/button';
import { index, store, update } from '@/routes/practice/patients';
import type { Person } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Patients', href: index() }] },
});

const { id, appointment } = defineProps<{
    /** Missing for a new patient. */
    id?: string;
    /** The visit a new patient came for. */
    appointment?: string | null;
    person: Person | null;
}>();

const title = id ? 'Edit patient' : 'New patient';
const form = id ? update.form(id) : store.form();
</script>

<template>
    <Head :title="title" />

    <div class="max-w-xl px-4 py-6">
        <Heading
            :title="title"
            :description="
                appointment
                    ? 'This is what was typed when they booked. Check it with them: a booker makes mistakes, and may be someone else.'
                    : undefined
            "
        />

        <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
            <input
                v-if="appointment"
                type="hidden"
                name="appointment"
                :value="appointment"
            />
            <PersonFields
                :person="person"
                required="date_of_birth"
                :errors="errors"
            />
            <Button size="lg" :disabled="processing">Save</Button>
        </Form>
    </div>
</template>
