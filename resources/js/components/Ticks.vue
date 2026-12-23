<script setup lang="ts" generic="Id extends string | number">
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { Option } from '@/types';

/** Any number of a short list. The form gets the ids of those that are ticked. */
defineProps<{
    name: string;
    label: string;
    options: Option<Id>[];
    ticked: Id[];
    error?: string;
}>();
</script>

<template>
    <fieldset>
        <legend class="text-sm font-medium">{{ label }}</legend>
        <Label
            v-for="option in options"
            :key="option.id"
            :for="`${name}-${option.id}`"
            class="flex min-h-11 items-center gap-3 font-normal"
        >
            <Checkbox
                :id="`${name}-${option.id}`"
                :name="`${name}[]`"
                :value="option.id"
                :default-value="ticked.includes(option.id)"
            />
            {{ option.name }}
        </Label>
        <InputError :message="error" />
    </fieldset>
</template>
