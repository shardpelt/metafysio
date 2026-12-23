<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Person } from '@/types';

/** The fields of App\Concerns\PersonValidationRules. */
defineProps<{
    person: Person | null;
    /** Besides the name. */
    required: 'phone' | 'date_of_birth';
    errors: Record<string, string>;
}>();

const languages = usePage().props.locales;
</script>

<template>
    <div class="space-y-6">
        <div class="grid gap-2">
            <Label for="name">Name</Label>
            <Input
                id="name"
                name="name"
                required
                maxlength="100"
                autocomplete="off"
                :default-value="person?.name"
            />
            <InputError :message="errors.name" />
        </div>
        <div class="grid gap-2">
            <Label for="phone">{{
                required === 'phone' ? 'Phone' : 'Phone, if there is one'
            }}</Label>
            <Input
                id="phone"
                name="phone"
                type="tel"
                :required="required === 'phone'"
                autocomplete="off"
                :default-value="person?.phone ?? ''"
            />
            <InputError :message="errors.phone" />
        </div>

        <div class="grid grid-cols-[2fr_1fr] gap-4">
            <div class="grid content-start gap-2">
                <Label for="email">Email, if there is one</Label>
                <Input
                    id="email"
                    name="email"
                    type="email"
                    maxlength="200"
                    autocomplete="off"
                    :default-value="person?.email ?? ''"
                />
                <InputError :message="errors.email" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="locale">Language</Label>
                <select
                    id="locale"
                    name="locale"
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                >
                    <option
                        v-for="(language, code) in languages"
                        :key="code"
                        :value="code"
                        :selected="code === person?.locale"
                    >
                        {{ language }}
                    </option>
                </select>
                <InputError :message="errors.locale" />
            </div>
        </div>
        <div class="grid gap-2">
            <Label for="date_of_birth">{{
                required === 'date_of_birth'
                    ? 'Date of birth'
                    : 'Date of birth, if you know it'
            }}</Label>
            <Input
                id="date_of_birth"
                name="date_of_birth"
                type="date"
                :required="required === 'date_of_birth'"
                :default-value="person?.date_of_birth ?? ''"
            />
            <InputError :message="errors.date_of_birth" />
        </div>

        <fieldset class="grid grid-cols-2 gap-4">
            <legend class="mb-3 text-sm text-muted-foreground">
                Under 18? Then the parent or guardian who agrees.
            </legend>
            <div class="grid content-start gap-2">
                <Label for="guardian_name">Name</Label>
                <Input
                    id="guardian_name"
                    name="guardian_name"
                    maxlength="100"
                    autocomplete="off"
                    :default-value="person?.guardian_name ?? ''"
                />
                <InputError :message="errors.guardian_name" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="guardian_phone">Phone</Label>
                <Input
                    id="guardian_phone"
                    name="guardian_phone"
                    type="tel"
                    autocomplete="off"
                    :default-value="person?.guardian_phone ?? ''"
                />
                <InputError :message="errors.guardian_phone" />
            </div>
        </fieldset>
    </div>
</template>
