<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { TranslatedText } from '@/types';

/**
 * One field per language of the site, for a text stored as App\Support\TranslatedText.
 * Only the main language (the first) can be required.
 */
defineProps<{
    name: string;
    label: string;
    value?: TranslatedText;
    errors: Record<string, string>;
    maxlength: number;
    required?: boolean;
    multiline?: boolean;
}>();

const locales = usePage().props.locales;
const mainLocale = Object.keys(locales)[0];
</script>

<template>
    <fieldset class="grid gap-3">
        <legend class="mb-3 text-sm font-medium">{{ label }}</legend>
        <div
            v-for="(language, locale) in locales"
            :key="locale"
            class="grid gap-2"
        >
            <Label
                :for="`${name}-${locale}`"
                class="font-normal text-muted-foreground"
            >
                {{ language }}
            </Label>
            <component
                :is="multiline ? Textarea : Input"
                :id="`${name}-${locale}`"
                :name="`${name}[${locale}]`"
                :default-value="value?.[locale]"
                :lang="locale"
                :maxlength="maxlength"
                :required="required && locale === mainLocale"
                :aria-invalid="`${name}.${locale}` in errors"
            />
            <InputError :message="errors[`${name}.${locale}`]" />
        </div>
    </fieldset>
</template>
