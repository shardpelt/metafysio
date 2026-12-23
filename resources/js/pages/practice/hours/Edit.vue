<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import AppointmentLinks from '@/components/AppointmentLinks.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PractitionerSwitch from '@/components/PractitionerSwitch.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, update } from '@/routes/practice/hours';
import { destroy, store } from '@/routes/practice/time-off';
import { calendar } from '@/routes/practice';
import type { AppointmentLink, OpeningHour, Option, TimeOff } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Opening hours', href: edit() }] },
});

const { hours } = defineProps<{
    /** Whose hours these are. */
    practitioner: number;
    practitioners: Option<number>[];
    hours: OpeningHour[];
    /** Booked at a time that isn't in the hours. */
    outside: AppointmentLink[];
    timeOff: TimeOff[];
}>();

/** Only the boss has something to say about everyone. */
const isBoss = usePage().props.auth.can.staff;

const weekdays = [
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
    'Sunday',
];

let lastKey = 0;
const week = ref(hours.map((hour) => ({ ...hour, key: ++lastKey })));

const hoursOn = (weekday: number) =>
    week.value.filter((hour) => hour.weekday === weekday);

function add(weekday: number) {
    // A closed day opens with the hours of the last open day before it, which are nearly always right.
    const example =
        hoursOn(weekday).length > 0
            ? []
            : hoursOn(
                  Math.max(
                      0,
                      ...week.value
                          .map((hour) => hour.weekday)
                          .filter((day) => day < weekday),
                  ),
              );
    const added =
        example.length > 0 ? example : [{ opens_at: '', closes_at: '' }];

    for (const { opens_at, closes_at } of added) {
        week.value.push({ weekday, opens_at, closes_at, key: ++lastKey });
    }
}

const firstDay = ref('');
const lastDay = ref('');

// Mostly it is one day, so the last day follows the first.
watch(firstDay, (day) => {
    if (lastDay.value < day) {
        lastDay.value = day;
    }
});
</script>

<template>
    <Head title="Opening hours" />

    <div class="max-w-2xl space-y-12 px-4 py-6">
        <PractitionerSwitch
            :practitioners="practitioners"
            :current="practitioner"
            :address="(id) => edit({ query: { practitioner: id } })"
            class="mb-6"
        />

        <section>
            <Heading
                title="Opening hours"
                description="When people can book, every week. The site shows them too."
            />
            <p class="-mt-4 mb-6 text-sm text-muted-foreground">
                Other hours on one date, or a day off?
                <Link
                    :href="calendar({ query: { practitioner, view: 'month' } })"
                    class="inline-flex min-h-11 items-center underline underline-offset-4"
                    >Tap that day in the month</Link
                >
            </p>

            <Form
                v-bind="update.form()"
                class="space-y-6"
                v-slot="{ errors, processing, clearErrors }"
            >
                <input
                    type="hidden"
                    name="practitioner"
                    :value="practitioner"
                />
                <div class="divide-y rounded-xl border bg-card">
                    <fieldset
                        v-for="(name, i) in weekdays"
                        :key="name"
                        class="grid gap-3 px-4 py-3 lg:grid-cols-[8rem_1fr]"
                    >
                        <legend class="sr-only">{{ name }}</legend>
                        <p
                            class="flex min-h-9 items-center self-start font-medium pointer-coarse:min-h-11"
                            aria-hidden="true"
                        >
                            {{ name }}
                        </p>
                        <div class="space-y-3">
                            <div
                                v-for="(hour, j) in hoursOn(i + 1)"
                                :key="hour.key"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <input
                                        type="hidden"
                                        :name="`hours[${week.indexOf(hour)}][weekday]`"
                                        :value="hour.weekday"
                                    />
                                    <Input
                                        v-model="hour.opens_at"
                                        :name="`hours[${week.indexOf(hour)}][opens_at]`"
                                        type="time"
                                        required
                                        class="w-32"
                                        :aria-label="`${name}, from`"
                                    />
                                    –
                                    <Input
                                        v-model="hour.closes_at"
                                        :name="`hours[${week.indexOf(hour)}][closes_at]`"
                                        type="time"
                                        required
                                        class="w-32"
                                        :aria-label="`${name}, until`"
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="pointer-coarse:size-11"
                                        :aria-label="`Remove ${hour.opens_at}–${hour.closes_at} on ${name}`"
                                        @click="
                                            week.splice(week.indexOf(hour), 1);
                                            clearErrors();
                                        "
                                    >
                                        <X />
                                    </Button>
                                    <Button
                                        v-if="j === hoursOn(i + 1).length - 1"
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="pointer-coarse:size-11"
                                        :aria-label="`Add hours on ${name}`"
                                        @click="add(i + 1)"
                                    >
                                        <Plus />
                                    </Button>
                                </div>
                                <InputError
                                    :message="
                                        errors[
                                            `hours.${week.indexOf(hour)}.opens_at`
                                        ] ??
                                        errors[
                                            `hours.${week.indexOf(hour)}.closes_at`
                                        ]
                                    "
                                />
                            </div>
                            <div
                                v-if="hoursOn(i + 1).length === 0"
                                class="flex items-center gap-3 text-muted-foreground"
                            >
                                Closed
                                <Button
                                    type="button"
                                    variant="outline"
                                    :aria-label="`Add hours on ${name}`"
                                    @click="add(i + 1)"
                                    >Add hours</Button
                                >
                            </div>
                        </div>
                    </fieldset>
                </div>

                <Button size="lg" :disabled="processing">Save</Button>
            </Form>

            <div v-if="outside.length > 0" class="mt-8">
                <p class="text-sm text-destructive">
                    Booked outside these hours. Move or cancel them, or leave
                    them if that is right:
                </p>
                <AppointmentLinks :appointments="outside" />
            </div>
        </section>

        <section>
            <Heading
                title="Time off"
                description="Nobody can book then, whatever the opening hours say."
            />

            <ul
                v-if="timeOff.length > 0"
                class="mb-8 divide-y rounded-xl border bg-card"
            >
                <li
                    v-for="stretch in timeOff"
                    :key="stretch.id"
                    class="flex items-center gap-3 px-4 py-3"
                >
                    <div class="flex-1">
                        <p class="font-medium">
                            {{ stretch.from }} – {{ stretch.until }}
                        </p>
                        <p
                            v-if="stretch.everyone && practitioners.length > 1"
                            class="text-sm text-muted-foreground"
                        >
                            Everyone
                        </p>
                        <p
                            v-if="stretch.note"
                            class="text-sm text-muted-foreground"
                        >
                            {{ stretch.note }}
                        </p>
                        <template v-if="stretch.inTheWay.length > 0">
                            <p class="mt-2 text-sm text-destructive">
                                Still booked then. Move or cancel:
                            </p>
                            <AppointmentLinks
                                :appointments="stretch.inTheWay"
                            />
                        </template>
                    </div>
                    <Form
                        v-if="!stretch.everyone || isBoss"
                        v-bind="destroy.form(stretch.id)"
                        v-slot="{ processing }"
                    >
                        <Button
                            variant="outline"
                            :disabled="processing"
                            :aria-label="`Remove time off from ${stretch.from}`"
                            >Remove</Button
                        >
                    </Form>
                </li>
            </ul>

            <Form
                v-bind="store.form()"
                class="space-y-6"
                :transform="
                    (data) => ({
                        starts_at: `${data.first_day}T${data.from}`,
                        ends_at: `${data.last_day}T${data.until}`,
                        note: data.note,
                        everyone: data.everyone,
                        practitioner,
                    })
                "
                reset-on-success
                @success="firstDay = lastDay = ''"
                v-slot="{ errors, processing }"
            >
                <div class="grid grid-cols-[2fr_1fr] gap-4">
                    <div class="grid content-start gap-2">
                        <Label for="first_day">First day</Label>
                        <Input
                            id="first_day"
                            v-model="firstDay"
                            name="first_day"
                            type="date"
                            required
                        />
                        <InputError :message="errors.starts_at" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="from">From</Label>
                        <Input
                            id="from"
                            name="from"
                            type="time"
                            required
                            default-value="00:00"
                        />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="last_day">Last day</Label>
                        <Input
                            id="last_day"
                            v-model="lastDay"
                            name="last_day"
                            type="date"
                            required
                            :min="firstDay"
                        />
                        <InputError :message="errors.ends_at" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="until">Until</Label>
                        <Input
                            id="until"
                            name="until"
                            type="time"
                            required
                            default-value="23:59"
                        />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="note">Note, only for staff</Label>
                    <Input id="note" name="note" maxlength="100" />
                    <InputError :message="errors.note" />
                </div>
                <Label
                    v-if="isBoss && practitioners.length > 1"
                    for="everyone"
                    class="flex min-h-11 items-center gap-3"
                >
                    <Checkbox id="everyone" name="everyone" value="1" />
                    For everyone, like a public holiday
                </Label>
                <Button size="lg" :disabled="processing">Add time off</Button>
            </Form>
        </section>
    </div>
</template>
