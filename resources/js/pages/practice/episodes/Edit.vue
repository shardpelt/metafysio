<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import ComplaintInput from '@/components/ComplaintInput.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { sideNames } from '@/lib/dossier';
import { update } from '@/routes/practice/episodes';
import { index } from '@/routes/practice/patients';
import { store } from '@/routes/practice/patients/episodes';
import type { Complaint, PatientLine, Region, Side } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Patients', href: index() }] },
});

const { patient, episode } = defineProps<{
    patient: PatientLine;
    regions: Region[];
    /** The most common first. */
    complaints: Complaint[];
    /** Missing for a new one. */
    episode?: {
        id: string;
        complaint_id: string;
        side: Side | null;
        opened_on: string;
        closed_on: string | null;
        diagnosis: string | null;
        referral: string | null;
        approved_visits: number | null;
    };
    /** The visit a new one is opened at. */
    appointment?: string | null;
    /** When a new one began: the day of that visit, or today. */
    day?: string;
}>();

const title = episode ? 'Edit episode' : 'New episode';
const form = episode ? update.form(episode.id) : store.form(patient.id);
</script>

<template>
    <Head :title="title" />

    <div class="max-w-4xl px-4 py-6">
        <Heading :title="title" :description="patient.name" />

        <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
            <input
                v-if="appointment"
                type="hidden"
                name="appointment"
                :value="appointment"
            />

            <div class="grid gap-2">
                <ComplaintInput
                    :regions="regions"
                    :complaints="complaints"
                    :chosen="episode?.complaint_id"
                />
                <InputError :message="errors.complaint_id" />
            </div>

            <fieldset>
                <legend class="mb-2 text-sm font-medium">Side</legend>
                <div class="flex flex-wrap gap-3">
                    <label
                        v-for="[value, name] in [
                            ['', 'none'],
                            ...Object.entries(sideNames),
                        ]"
                        :key="value"
                        class="flex min-h-11 items-center gap-2 rounded-md border bg-card px-4"
                    >
                        <input
                            type="radio"
                            name="side"
                            :value="value"
                            :checked="value === (episode?.side ?? '')"
                            class="size-5 accent-foreground"
                        />
                        {{ name }}
                    </label>
                </div>
                <InputError :message="errors.side" />
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid content-start gap-2">
                    <Label for="opened_on">From</Label>
                    <Input
                        id="opened_on"
                        name="opened_on"
                        type="date"
                        required
                        :default-value="episode?.opened_on ?? day"
                    />
                    <InputError :message="errors.opened_on" />
                </div>
                <div v-if="episode" class="grid content-start gap-2">
                    <Label for="closed_on">Closed on</Label>
                    <Input
                        id="closed_on"
                        name="closed_on"
                        type="date"
                        :default-value="episode.closed_on ?? undefined"
                        aria-describedby="closed-help"
                    />
                    <p id="closed-help" class="text-sm text-muted-foreground">
                        Leave it empty while they are being treated.
                    </p>
                    <InputError :message="errors.closed_on" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="diagnosis">Diagnosis</Label>
                <Textarea
                    id="diagnosis"
                    name="diagnosis"
                    maxlength="2000"
                    :default-value="episode?.diagnosis ?? undefined"
                />
                <InputError :message="errors.diagnosis" />
            </div>

            <div class="grid gap-2">
                <Label for="referral">Referred by</Label>
                <Input
                    id="referral"
                    name="referral"
                    maxlength="500"
                    autocomplete="off"
                    placeholder="Which doctor, and when"
                    :default-value="episode?.referral ?? undefined"
                />
                <InputError :message="errors.referral" />
            </div>

            <div class="grid gap-2">
                <Label for="approved_visits">Approved visits</Label>
                <Input
                    id="approved_visits"
                    name="approved_visits"
                    type="number"
                    min="1"
                    max="999"
                    class="w-28"
                    :default-value="episode?.approved_visits ?? undefined"
                    aria-describedby="approved-help"
                />
                <p id="approved-help" class="text-sm text-muted-foreground">
                    Only when an insurer agreed to a number.
                </p>
                <InputError :message="errors.approved_visits" />
            </div>

            <Button size="lg" :disabled="processing">Save</Button>
        </Form>
    </div>
</template>
