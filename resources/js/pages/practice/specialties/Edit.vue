<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import TranslatedInput from '@/components/TranslatedInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/practice/specialties';
import type { Service, Specialty } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Specialties', href: index() }] },
});

const { specialty, position } = defineProps<{
    /** Missing for a new specialty, which gets a position at the end. */
    specialty?: Specialty;
    position?: number;
    services: Service[];
    /** Its page on the site, per language. */
    addresses?: string[];
}>();

const mainLocale = Object.keys(usePage().props.locales)[0];
const title = specialty ? 'Edit specialty' : 'New specialty';
const form = specialty ? update.form(specialty.id) : store.form();
</script>

<template>
    <Head :title="title" />

    <div class="max-w-xl px-4 py-6">
        <Heading :title="title" />

        <div v-if="addresses" class="mb-6 rounded-xl border bg-card p-4">
            <p class="text-sm font-medium">Address for an ad</p>
            <a
                v-for="address in addresses"
                :key="address"
                :href="address"
                class="flex min-h-11 items-center text-sm break-all underline underline-offset-4"
                >{{ address }}</a
            >
            <p class="text-sm text-muted-foreground">
                It stays the same when you change the name.
            </p>
        </div>

        <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
            <TranslatedInput
                name="name"
                label="Name"
                :value="specialty?.name"
                :errors="errors"
                :maxlength="60"
                required
            />
            <TranslatedInput
                name="summary"
                label="Summary"
                :value="specialty?.summary"
                :errors="errors"
                :maxlength="160"
                multiline
                required
            />
            <TranslatedInput
                name="body"
                label="Text. An empty line starts a new paragraph"
                :value="specialty?.body"
                :errors="errors"
                :maxlength="3000"
                multiline
            />

            <div class="grid grid-cols-[2fr_1fr] gap-4">
                <div class="grid content-start gap-2">
                    <Label for="service_id">First visit</Label>
                    <select
                        id="service_id"
                        name="service_id"
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        aria-describedby="service-help"
                    >
                        <option value="">None</option>
                        <option
                            v-for="service in services"
                            :key="service.id"
                            :value="service.id"
                            :selected="service.id === specialty?.service_id"
                        >
                            {{ service.name[mainLocale] }}
                        </option>
                    </select>
                    <p id="service-help" class="text-sm text-muted-foreground">
                        The page shows its length and price.
                    </p>
                    <InputError :message="errors.service_id" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="position">Place in the list</Label>
                    <Input
                        id="position"
                        name="position"
                        type="number"
                        min="1"
                        max="99"
                        required
                        :default-value="specialty?.position ?? position"
                    />
                    <InputError :message="errors.position" />
                </div>
            </div>

            <Label for="is_published" class="flex min-h-11 items-center gap-3">
                <Checkbox
                    id="is_published"
                    name="is_published"
                    :default-value="specialty?.is_published ?? false"
                />
                Show on the site
            </Label>

            <Button size="lg" :disabled="processing">Save</Button>
        </Form>
    </div>
</template>
