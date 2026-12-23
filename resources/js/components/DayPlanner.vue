<script setup lang="ts">
import { Form, Link, usePage } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { clock } from '@/lib/clock';
import { calendar } from '@/routes/practice';
import {
    destroy as closeExtra,
    store as openExtra,
} from '@/routes/practice/extra-hours';
import { destroy as unblock, store as block } from '@/routes/practice/time-off';
import type { MonthDay } from '@/types';

/** What is special about one day of a practitioner, and the ways to change it. Goes in a dialog. */
defineProps<{
    day: MonthDay;
    practitioner: number;
    /** There is nobody else to block the day for. */
    alone: boolean;
}>();

const emit = defineEmits<{ done: [] }>();

/** Only the boss has something to say about everyone. */
const isBoss = usePage().props.auth.can.staff;
</script>

<template>
    <DialogTitle>{{ day.label }}</DialogTitle>
    <DialogDescription>
        {{ day.open.length ? day.open.map(clock).join(', ') : 'Closed'
        }}{{ day.booked ? ` · ${day.booked} booked` : '' }}
    </DialogDescription>

    <Button as-child size="lg" variant="outline">
        <Link
            :href="
                calendar({
                    query: { practitioner, view: 'day', date: day.date },
                })
            "
            >See this day</Link
        >
    </Button>

    <ul
        v-if="day.off.length || day.extra.length"
        class="divide-y rounded-xl border"
    >
        <li
            v-for="off in day.off"
            :key="off.id"
            class="flex items-center justify-between gap-3 p-3 text-sm"
        >
            <span>
                <span class="block font-medium"
                    >{{ off.note ?? 'Time off'
                    }}{{ off.everyone && !alone ? ', for everyone' : '' }}</span
                >
                <span class="text-muted-foreground"
                    >{{ off.from }} – {{ off.until }}</span
                >
            </span>
            <Form
                v-if="!off.everyone || isBoss"
                v-bind="unblock.form(off.id)"
                :options="{ preserveScroll: true }"
                v-slot="{ processing }"
            >
                <Button size="lg" variant="outline" :disabled="processing"
                    >Remove</Button
                >
            </Form>
        </li>
        <li
            v-for="extra in day.extra"
            :key="extra.id"
            class="flex items-center justify-between gap-3 p-3 text-sm"
        >
            <span>
                <span class="block font-medium">Extra hours</span>
                <span class="text-muted-foreground">{{ clock(extra) }}</span>
            </span>
            <Form
                v-bind="closeExtra.form(extra.id)"
                :options="{ preserveScroll: true }"
                v-slot="{ processing }"
            >
                <Button size="lg" variant="outline" :disabled="processing"
                    >Remove</Button
                >
            </Form>
        </li>
    </ul>

    <template v-if="!day.past">
        <Form
            v-bind="block.form()"
            :transform="
                (data) => ({
                    practitioner,
                    starts_at: `${day.date}T${data.from}`,
                    ends_at: `${day.date}T${data.until}`,
                    note: data.note,
                    everyone: data.everyone,
                })
            "
            :options="{ preserveScroll: true }"
            class="grid gap-3 border-t pt-4"
            v-slot="{ errors, processing }"
            @success="emit('done')"
        >
            <h3 class="font-semibold">Block the day, or a part of it</h3>
            <div class="grid grid-cols-2 gap-3">
                <div class="grid gap-2">
                    <Label for="off-from">From</Label>
                    <Input
                        id="off-from"
                        name="from"
                        type="time"
                        required
                        default-value="00:00"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="off-until">Until</Label>
                    <Input
                        id="off-until"
                        name="until"
                        type="time"
                        required
                        default-value="23:59"
                    />
                </div>
            </div>
            <InputError :message="errors.starts_at ?? errors.ends_at" />
            <div class="grid gap-2">
                <Label for="off-note">Note, only for staff</Label>
                <Input id="off-note" name="note" maxlength="100" />
                <InputError :message="errors.note" />
            </div>
            <Label
                v-if="isBoss && !alone"
                for="off-everyone"
                class="flex min-h-11 items-center gap-3"
            >
                <Checkbox id="off-everyone" name="everyone" value="1" />
                For everyone, like a public holiday
            </Label>
            <Button size="lg" :disabled="processing">Block</Button>
        </Form>

        <Form
            v-bind="openExtra.form()"
            :options="{ preserveScroll: true }"
            class="grid gap-3 border-t pt-4"
            v-slot="{ errors, processing }"
            @success="emit('done')"
        >
            <h3 class="font-semibold">Open extra hours, only on this day</h3>
            <input type="hidden" name="practitioner" :value="practitioner" />
            <input type="hidden" name="date" :value="day.date" />
            <div class="grid grid-cols-2 gap-3">
                <div class="grid gap-2">
                    <Label for="extra-from">From</Label>
                    <Input
                        id="extra-from"
                        name="opens_at"
                        type="time"
                        required
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="extra-until">Until</Label>
                    <Input
                        id="extra-until"
                        name="closes_at"
                        type="time"
                        required
                    />
                </div>
            </div>
            <InputError
                :message="errors.date ?? errors.opens_at ?? errors.closes_at"
            />
            <Button size="lg" variant="outline" :disabled="processing"
                >Open</Button
            >
        </Form>
    </template>
</template>
