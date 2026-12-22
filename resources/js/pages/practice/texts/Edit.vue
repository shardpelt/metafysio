<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import TranslatedInput from '@/components/TranslatedInput.vue';
import { Button } from '@/components/ui/button';
import { index, update } from '@/routes/practice/texts';
import type { SiteText } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Texts', href: index() }] },
});

defineProps<{ group: string; title: string; texts: SiteText[] }>();
</script>

<template>
    <Head :title="title" />

    <div class="max-w-xl px-4 py-6">
        <Heading
            :title="title"
            description="Empty a field to get the original text back."
        />

        <Form
            v-bind="update.form(group)"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <TranslatedInput
                v-for="text in texts"
                :key="text.name"
                :name="text.name"
                :label="text.label"
                :value="text.value"
                :errors="errors"
                :maxlength="text.max"
                :multiline="text.multiline"
            />

            <Button size="lg" :disabled="processing">Save</Button>
        </Form>
    </div>
</template>
