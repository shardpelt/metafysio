<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** When an appointment is, as the clock on Aruba says. */
defineProps<{
    date?: string;
    time?: string;
    errors: Record<string, string>;
}>();
</script>

<template>
    <div class="grid grid-cols-[2fr_1fr] gap-4">
        <div class="grid content-start gap-2">
            <Label for="date">Day</Label>
            <Input
                id="date"
                name="date"
                type="date"
                required
                :default-value="date"
            />
            <InputError :message="errors.date" />
        </div>
        <div class="grid content-start gap-2">
            <Label for="time">Time</Label>
            <Input
                id="time"
                name="time"
                type="time"
                required
                :default-value="time"
            />
            <InputError :message="errors.time" />
        </div>
    </div>
</template>
