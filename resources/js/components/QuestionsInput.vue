<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import TranslatedInput from '@/components/TranslatedInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { Question } from '@/types';

/** The practice's own questions, in order: App\Concerns\QuestionValidationRules. */
const { questions, errors } = defineProps<{
    questions: Question[];
    /** How many fit. */
    most: number;
    errors: Record<string, string>;
}>();

const kinds = {
    line: 'One line',
    text: 'A longer text',
    yes_no: 'Yes or no',
    choice: 'One of a list',
    choices: 'Any number of a list',
} as const;

const mainLocale = Object.keys(usePage().props.locales)[0];

let lastKey = 0;

function row(question?: Question) {
    return {
        key: ++lastKey,
        kind: question?.kind ?? ('line' as Question['kind']),
        when: question?.when ?? '',
        // What a follow-up below can wait for, while it is being typed.
        options: question?.options[mainLocale] ?? '',
        // What was saved, for the fields that keep their own text.
        saved: question,
    };
}

const list = ref(questions.map(row));

/** They name a question by its number, so they are true until one is added or removed. */
const messages = ref(errors);
watch(
    () => errors,
    (sent) => (messages.value = sent),
);

function change(at: number, removed: number, ...added: typeof list.value) {
    list.value.splice(at, removed, ...added);
    messages.value = {};
}

/** The answers of the question that number i would follow, and the number of that question. */
function above(i: number) {
    const parent = list.value.findLastIndex(({ when }, j) => j < i && !when);

    if (parent === -1) {
        return { number: 0, answers: [] };
    }

    const { kind, options } = list.value[parent];
    const answers =
        kind === 'yes_no'
            ? ['yes', 'no']
            : kind === 'choice' || kind === 'choices'
              ? options
                    .split('\n')
                    .map((line) => line.trim())
                    .filter(Boolean)
              : [];

    return { number: parent + 1, answers };
}
</script>

<template>
    <section class="space-y-4">
        <slot />

        <fieldset
            v-for="(question, i) in list"
            :key="question.key"
            class="space-y-4 rounded-xl border bg-card p-4"
            :class="{ 'ml-6': question.when }"
        >
            <legend class="sr-only">Question {{ i + 1 }}</legend>
            <TranslatedInput
                :name="`questions[${i}][text]`"
                :label="`Question ${i + 1}`"
                :value="question.saved?.text"
                :errors="messages"
                :maxlength="200"
                required
            />

            <div class="flex flex-wrap items-end gap-x-6 gap-y-4">
                <div class="grid gap-2">
                    <Label :for="`kind-${question.key}`">Answer</Label>
                    <select
                        :id="`kind-${question.key}`"
                        v-model="question.kind"
                        :name="`questions[${i}][kind]`"
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option
                            v-for="(label, kind) in kinds"
                            :key="kind"
                            :value="kind"
                        >
                            {{ label }}
                        </option>
                    </select>
                </div>
                <div
                    v-if="question.when || above(i).answers.length > 0"
                    class="grid gap-2"
                >
                    <Label :for="`when-${question.key}`">Ask it</Label>
                    <select
                        :id="`when-${question.key}`"
                        v-model="question.when"
                        :name="`questions[${i}][when]`"
                        class="h-9 max-w-full rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Always</option>
                        <option
                            v-for="answer in above(i).answers"
                            :key="answer"
                            :value="answer"
                        >
                            After “{{ answer }}” to question
                            {{ above(i).number }}
                        </option>
                        <option
                            v-if="
                                question.when &&
                                !above(i).answers.includes(question.when)
                            "
                            :value="question.when"
                        >
                            After “{{ question.when }}”, which is no answer any
                            more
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
                        :default-value="question.saved?.required ?? false"
                    />
                    Has to be answered
                </Label>
            </div>
            <InputError :message="messages[`questions.${i}.when`]" />

            <TranslatedInput
                v-if="question.kind === 'choice' || question.kind === 'choices'"
                :name="`questions[${i}][options]`"
                label="Answers to choose from, one on each line"
                :value="question.saved?.options"
                :errors="messages"
                :maxlength="1000"
                required
                multiline
                @main="question.options = $event"
            />

            <div class="flex flex-wrap gap-3">
                <Button
                    v-if="list.length < most"
                    type="button"
                    variant="outline"
                    size="lg"
                    @click="change(i + 1, 0, row())"
                >
                    <Plus /> Add one below
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="lg"
                    @click="change(i, 1)"
                >
                    <X /> Remove
                </Button>
            </div>
        </fieldset>
        <InputError :message="messages.questions" />

        <Button
            v-if="list.length === 0"
            type="button"
            variant="outline"
            size="lg"
            @click="change(0, 0, row())"
        >
            <Plus /> Add a question
        </Button>
        <p
            v-else-if="list.length >= most"
            class="text-sm text-muted-foreground"
        >
            That is the most: {{ most }}.
        </p>
    </section>
</template>
