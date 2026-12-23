<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import type { Option } from '@/types';

/** Who treats. No question while there is only one. */
defineProps<{
    practitioners: Option<number>[];
    chosen: number;
    error?: string;
}>();
</script>

<template>
    <input
        v-if="practitioners.length === 1"
        type="hidden"
        name="practitioner"
        :value="practitioners[0].id"
    />
    <div v-else class="grid gap-2">
        <Label for="practitioner">With</Label>
        <select
            id="practitioner"
            name="practitioner"
            required
            class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
        >
            <!-- Whoever had the appointment may have left: then someone chooses, instead of the first in the list. -->
            <option
                v-if="!practitioners.some(({ id }) => id === chosen)"
                value=""
                selected
                disabled
            >
                Choose who
            </option>
            <option
                v-for="{ id, name } in practitioners"
                :key="id"
                :value="id"
                :selected="id === chosen"
            >
                {{ name }}
            </option>
        </select>
        <InputError :message="error" />
    </div>
</template>
