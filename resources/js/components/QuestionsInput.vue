<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import TranslatedInput from '@/components/TranslatedInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { BookingQuestion } from '@/types';

/** What the booking form of a service asks besides who comes and how to reach them. */
const { questions } = defineProps<{
    questions: BookingQuestion[];
    /** How many fit. */
    most: number;
    errors: Record<string, string>;
}>();

const kinds = {
    line: 'One line',
    text: 'A longer text',
    yes_no: 'Yes or no',
} as const;

let lastKey = 0;
const list = ref<(Partial<BookingQuestion> & { key: number })[]>(
    questions.map((question) => ({ ...question, key: ++lastKey })),
);
</script>

<template>
    <section class="space-y-4">
        <div>
            <h2 class="font-semibold">Questions on the booking form</h2>
            <p class="text-sm text-muted-foreground">
                The form already asks who comes, the date of birth, phone and
                email. At most {{ most }} of your own: every question makes
                someone give up. Only staff who treat see the answers.
            </p>
        </div>

        <fieldset
            v-for="(question, i) in list"
            :key="question.key"
            class="space-y-4 rounded-xl border bg-card p-4"
        >
            <legend class="sr-only">Question {{ i + 1 }}</legend>
            <TranslatedInput
                :name="`questions[${i}][text]`"
                :label="`Question ${i + 1}`"
                :value="question.text"
                :errors="errors"
                :maxlength="200"
                required
            />
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="grid gap-2">
                    <Label :for="`kind-${question.key}`">Answer</Label>
                    <select
                        :id="`kind-${question.key}`"
                        :name="`questions[${i}][kind]`"
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option
                            v-for="(label, kind) in kinds"
                            :key="kind"
                            :value="kind"
                            :selected="kind === question.kind"
                        >
                            {{ label }}
                        </option>
                    </select>
                </div>
                <Label
                    :for="`required-${question.key}`"
                    class="flex min-h-11 items-center gap-3 font-normal"
                >
                    <Checkbox
                        :id="`required-${question.key}`"
                        :name="`questions[${i}][required]`"
                        :default-value="question.required ?? false"
                    />
                    Has to be answered
                </Label>
                <Button
                    type="button"
                    variant="outline"
                    size="lg"
                    @click="list.splice(i, 1)"
                >
                    <X /> Remove
                </Button>
            </div>
        </fieldset>
        <InputError :message="errors.questions" />

        <Button
            v-if="list.length < most"
            type="button"
            variant="outline"
            size="lg"
            @click="list.push({ key: ++lastKey })"
        >
            <Plus /> Add a question
        </Button>
    </section>
</template>
