<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import QuestionsInput from '@/components/QuestionsInput.vue';
import Ticks from '@/components/Ticks.vue';
import TranslatedInput from '@/components/TranslatedInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/practice/services';
import type { Option, Service } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Services', href: index() }] },
});

const { service } = defineProps<{
    /** Missing for a new service. */
    service?: Service;
    practitioners: Option<number>[];
    questionnaires: Option[];
    /** Who does it now. Missing for a new service. */
    doneBy?: number[];
    /** How many questions fit on the form. */
    mostQuestions: number;
}>();

const title = service ? 'Edit service' : 'New service';
const form = service ? update.form(service.id) : store.form();
</script>

<template>
    <Head :title="title" />

    <div class="max-w-xl px-4 py-6">
        <Heading :title="title" />

        <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
            <TranslatedInput
                name="name"
                label="Name"
                :value="service?.name"
                :errors="errors"
                :maxlength="80"
                required
            />
            <TranslatedInput
                name="description"
                label="Description"
                :value="service?.description"
                :errors="errors"
                :maxlength="500"
                multiline
            />

            <div class="grid grid-cols-2 gap-4">
                <div class="grid content-start gap-2">
                    <Label for="minutes">Length in minutes</Label>
                    <Input
                        id="minutes"
                        name="minutes"
                        type="number"
                        min="5"
                        max="240"
                        required
                        :default-value="service?.minutes ?? 30"
                    />
                    <InputError :message="errors.minutes" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="price">Price (AWG)</Label>
                    <Input
                        id="price"
                        name="price"
                        type="number"
                        min="0"
                        max="99999"
                        step="0.01"
                        :default-value="service?.price ?? ''"
                        aria-describedby="price-help"
                    />
                    <p id="price-help" class="text-sm text-muted-foreground">
                        Leave empty to show no price.
                    </p>
                    <InputError :message="errors.price" />
                </div>
            </div>

            <Ticks
                name="practitioners"
                label="Who does this?"
                :options="practitioners"
                :ticked="doneBy ?? practitioners.map(({ id }) => id)"
                :error="errors.practitioners"
            />

            <QuestionsInput
                :questions="service?.questions ?? []"
                :most="mostQuestions"
                :errors="errors"
            >
                <div>
                    <h2 class="font-semibold">Questions on the booking form</h2>
                    <p class="text-sm text-muted-foreground">
                        The form already asks who comes, the date of birth,
                        phone and email. At most {{ mostQuestions }} of your
                        own: every question makes someone give up. Only staff
                        who treat see the answers.
                    </p>
                </div>
            </QuestionsInput>

            <div v-if="questionnaires.length > 0" class="grid gap-2">
                <Label for="questionnaire_id"
                    >Questionnaire before the visit</Label
                >
                <select
                    id="questionnaire_id"
                    name="questionnaire_id"
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                >
                    <option value="">None</option>
                    <option
                        v-for="{ id, name } in questionnaires"
                        :key="id"
                        :value="id"
                        :selected="id === service?.questionnaire_id"
                    >
                        {{ name }}
                    </option>
                </select>
                <InputError :message="errors.questionnaire_id" />
            </div>

            <Label for="is_published" class="flex min-h-11 items-center gap-3">
                <Checkbox
                    id="is_published"
                    name="is_published"
                    :default-value="service?.is_published ?? true"
                />
                Show on the site
            </Label>

            <Button size="lg" :disabled="processing">Save</Button>
        </Form>
    </div>
</template>
