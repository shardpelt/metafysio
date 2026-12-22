<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import TranslatedInput from '@/components/TranslatedInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, update } from '@/routes/practice/texts';
import type { SiteText } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Texts', href: index() }] },
});

defineProps<{ group: string; title: string; texts: SiteText[] }>();

const mainLocale = Object.keys(usePage().props.locales)[0];
</script>

<template>
    <Head :title="title" />

    <div class="max-w-xl px-4 py-6">
        <Heading
            :title="title"
            description="An empty field shows our original text on the site, or nothing where there was none."
        />

        <Form
            v-bind="update.form(group)"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <template v-for="text in texts" :key="text.name">
                <div v-if="text.format" class="grid gap-3">
                    <Label :for="text.name">{{ text.label }}</Label>
                    <Input
                        :id="text.name"
                        :name="`${text.name}[${mainLocale}]`"
                        :type="text.format === 'phone' ? 'tel' : 'email'"
                        :default-value="text.value[mainLocale]"
                        :maxlength="text.max"
                        :placeholder="
                            text.format === 'phone' ? '+297 560 1234' : ''
                        "
                        :aria-invalid="`${text.name}.${mainLocale}` in errors"
                    />
                    <InputError
                        :message="errors[`${text.name}.${mainLocale}`]"
                    />
                </div>
                <TranslatedInput
                    v-else
                    :name="text.name"
                    :label="text.label"
                    :value="text.value"
                    :errors="errors"
                    :maxlength="text.max"
                    :multiline="text.multiline"
                />
            </template>

            <Button size="lg" :disabled="processing">Save</Button>
        </Form>
    </div>
</template>
