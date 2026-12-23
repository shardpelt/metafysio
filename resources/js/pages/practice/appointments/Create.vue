<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import DayAndTime from '@/components/DayAndTime.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PractitionerSelect from '@/components/PractitionerSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { calendar } from '@/routes/practice';
import { store } from '@/routes/practice/appointments';
import type { Option } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendar', href: calendar() }] },
});

const { proposal } = defineProps<{
    services: { id: string; name: string; minutes: number }[];
    practitioners: Option<number>[];
    practitioner: number;
    /** The next visit of someone who was here before. */
    proposal: {
        service_id: string;
        date: string;
        time: string;
        name: string;
        phone: string | null;
        email: string | null;
        locale: string;
        date_of_birth: string | null;
        guardian_name: string | null;
        guardian_phone: string | null;
    } | null;
}>();

const title = proposal ? 'Next visit' : 'New appointment';
const languages = usePage().props.locales;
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
                :date="proposal?.date"
                :time="proposal?.time"
                :errors="errors"
            />

            <div class="grid gap-2">
                <Label for="name">Who comes</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    maxlength="100"
                    autocomplete="off"
                    :default-value="proposal?.name"
                />
                <InputError :message="errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="phone">Phone</Label>
                <Input
                    id="phone"
                    name="phone"
                    type="tel"
                    required
                    autocomplete="off"
                    :default-value="proposal?.phone ?? ''"
                />
                <InputError :message="errors.phone" />
            </div>

            <div class="grid grid-cols-[2fr_1fr] gap-4">
                <div class="grid content-start gap-2">
                    <Label for="email">Email, if there is one</Label>
                    <Input
                        id="email"
                        name="email"
                        type="email"
                        maxlength="200"
                        autocomplete="off"
                        :default-value="proposal?.email ?? ''"
                    />
                    <InputError :message="errors.email" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="locale">Language</Label>
                    <select
                        id="locale"
                        name="locale"
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option
                            v-for="(language, code) in languages"
                            :key="code"
                            :value="code"
                            :selected="code === proposal?.locale"
                        >
                            {{ language }}
                        </option>
                    </select>
                    <InputError :message="errors.locale" />
                </div>
            </div>
            <div class="grid gap-2">
                <Label for="date_of_birth">Date of birth, if you know it</Label>
                <Input
                    id="date_of_birth"
                    name="date_of_birth"
                    type="date"
                    :default-value="proposal?.date_of_birth ?? ''"
                />
                <InputError :message="errors.date_of_birth" />
            </div>

            <fieldset class="grid grid-cols-2 gap-4">
                <legend class="mb-3 text-sm text-muted-foreground">
                    Under 18? Then the parent or guardian who agrees.
                </legend>
                <div class="grid content-start gap-2">
                    <Label for="guardian_name">Name</Label>
                    <Input
                        id="guardian_name"
                        name="guardian_name"
                        maxlength="100"
                        autocomplete="off"
                        :default-value="proposal?.guardian_name ?? ''"
                    />
                    <InputError :message="errors.guardian_name" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="guardian_phone">Phone</Label>
                    <Input
                        id="guardian_phone"
                        name="guardian_phone"
                        type="tel"
                        autocomplete="off"
                        :default-value="proposal?.guardian_phone ?? ''"
                    />
                    <InputError :message="errors.guardian_phone" />
                </div>
            </fieldset>

            <Button size="lg" :disabled="processing"
                >Make the appointment</Button
            >
        </Form>
    </div>
</template>
