<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import QuestionsInput from '@/components/QuestionsInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/practice/questionnaires';
import type { Questionnaire } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Questionnaires', href: index() }] },
});

const { questionnaire } = defineProps<{
    /** Missing for a new one. */
    questionnaire?: Questionnaire;
    mostQuestions: number;
}>();

const title = questionnaire ? 'Edit questionnaire' : 'New questionnaire';
const form = questionnaire ? update.form(questionnaire.id) : store.form();
</script>

<template>
    <Head :title="title" />

    <div class="max-w-xl px-4 py-6">
        <Heading
            :title="title"
            description="What was already answered stays as it was."
        />

        <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    maxlength="80"
                    autocomplete="off"
                    :default-value="questionnaire?.name"
                    aria-describedby="name-help"
                />
                <p id="name-help" class="text-sm text-muted-foreground">
                    Only staff see this.
                </p>
                <InputError :message="errors.name" />
            </div>

            <QuestionsInput
                :questions="questionnaire?.questions ?? []"
                :most="mostQuestions"
                :errors="errors"
            />

            <Button size="lg" :disabled="processing">Save</Button>
        </Form>
    </div>
</template>
