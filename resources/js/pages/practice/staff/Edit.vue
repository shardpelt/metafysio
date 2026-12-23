<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppointmentLinks from '@/components/AppointmentLinks.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import Ticks from '@/components/Ticks.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { staffRoles } from '@/lib/staffRoles';
import { index, store, update } from '@/routes/practice/staff';
import type { AppointmentLink, Option, Staff } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Staff', href: index() }] },
});

const { staff } = defineProps<{
    /** Missing for someone new. */
    staff?: Staff;
    services: Option[];
    /** What they do now. Missing for someone new. */
    does?: string[];
    /** Still booked with someone who doesn't treat any more. */
    leftBehind?: AppointmentLink[];
}>();

const title = staff ? 'Edit login' : 'New login';
const form = staff ? update.form(staff.id) : store.form();
const chosen = ref(staff?.role ?? 'practitioner');
const isYou = staff?.id === usePage().props.auth.user.id;
</script>

<template>
    <Head :title="title" />

    <div class="max-w-xl px-4 py-6">
        <Heading
            :title="title"
            :description="
                staff
                    ? undefined
                    : 'They get an email that tells them how to choose a password.'
            "
        />

        <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    maxlength="255"
                    autocomplete="off"
                    :default-value="staff?.name"
                />
                <InputError :message="errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="email">Email, to log in with</Label>
                <Input
                    id="email"
                    name="email"
                    type="email"
                    required
                    maxlength="255"
                    autocomplete="off"
                    :default-value="staff?.email"
                />
                <InputError :message="errors.email" />
            </div>

            <p v-if="isYou" class="text-sm text-muted-foreground">
                This is you. Someone else can change your role or switch you
                off.
            </p>
            <template v-else>
                <fieldset>
                    <legend class="mb-2 text-sm font-medium">Role</legend>
                    <div class="divide-y rounded-xl border bg-card">
                        <label
                            v-for="(role, value) in staffRoles"
                            :key="value"
                            class="flex min-h-14 items-center gap-3 px-4 py-3"
                        >
                            <input
                                type="radio"
                                v-model="chosen"
                                name="role"
                                :value="value"
                                required
                                class="size-5 shrink-0 accent-primary"
                            />
                            <span>
                                <span class="block font-medium">{{
                                    role.name
                                }}</span>
                                <span class="text-sm text-muted-foreground">{{
                                    role.opens
                                }}</span>
                            </span>
                        </label>
                    </div>
                    <InputError :message="errors.role" />
                </fieldset>

                <Label for="is_active" class="flex min-h-11 items-center gap-3">
                    <Checkbox
                        id="is_active"
                        name="is_active"
                        :default-value="staff?.is_active ?? true"
                    />
                    Can log in. Switch this off when someone leaves.
                </Label>
            </template>

            <Ticks
                v-if="chosen !== 'owner'"
                name="services"
                label="Can be booked for"
                :options="services"
                :ticked="does ?? services.map(({ id }) => id)"
                :error="errors.services"
            />

            <Button size="lg" :disabled="processing">Save</Button>
        </Form>

        <div v-if="leftBehind?.length" class="mt-8">
            <p class="text-sm text-destructive">
                Still booked with them. Give each one to someone else with Move,
                or cancel it:
            </p>
            <AppointmentLinks :appointments="leftBehind" />
        </div>
    </div>
</template>
