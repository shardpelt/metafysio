<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { regionNames } from '@/lib/dossier';
import { index, store, update } from '@/routes/practice/complaints';
import type { Complaint, Region } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Complaints', href: index() }] },
});

const { complaint } = defineProps<{
    regions: Region[];
    /** Missing for a new one. */
    complaint?: Complaint & { is_hidden: boolean };
}>();

const title = complaint ? 'Edit complaint' : 'New complaint';
const form = complaint ? update.form(complaint.id) : store.form();
</script>

<template>
    <Head :title="title" />

    <div class="max-w-xl px-4 py-6">
        <Heading
            :title="title"
            :description="
                complaint
                    ? 'A new name shows in every dossier that has it.'
                    : undefined
            "
        />

        <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
            <div class="grid gap-2">
                <Label for="region">Region</Label>
                <select
                    id="region"
                    name="region"
                    required
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                >
                    <option
                        v-for="region in regions"
                        :key="region"
                        :value="region"
                        :selected="region === complaint?.region"
                    >
                        {{ regionNames[region] }}
                    </option>
                </select>
                <InputError :message="errors.region" />
            </div>

            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    maxlength="80"
                    autocomplete="off"
                    :default-value="complaint?.name"
                />
                <InputError :message="errors.name" />
            </div>

            <Label
                for="is_hidden"
                class="flex min-h-11 items-center gap-3 font-normal"
            >
                <Checkbox
                    id="is_hidden"
                    name="is_hidden"
                    :default-value="complaint?.is_hidden ?? false"
                />
                Hide it for new episodes
            </Label>

            <Button size="lg" :disabled="processing">Save</Button>
        </Form>
    </div>
</template>
