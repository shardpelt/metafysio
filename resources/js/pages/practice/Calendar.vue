<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import PractitionerSwitch from '@/components/PractitionerSwitch.vue';
import { Button } from '@/components/ui/button';
import { calendar } from '@/routes/practice';
import { create, show } from '@/routes/practice/appointments';
import type { AppointmentStatus, CalendarDay, Option, Stretch } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendar', href: calendar() }] },
});

const { days, practitioner } = defineProps<{
    /** Whose calendar this is. */
    practitioner: number;
    practitioners: Option<number>[];
    view: 'day' | 'week';
    date: string;
    title: string;
    previous: string;
    next: string;
    days: CalendarDay[];
}>();

/** This calendar, at another day or in another view. */
const to = (query: Record<string, string | number>) =>
    calendar({ query: { practitioner, ...query } });

/** Half an hour is high enough to tap, and to show who comes. */
const PIXELS_PER_MINUTE = 1.6;

/** Goes before the service: there is room for two lines. */
const outcomes: Partial<Record<AppointmentStatus, string>> = {
    attended: 'Attended',
    missed: 'Missed',
};

const shown = computed(() =>
    days.length === 1
        ? days
        : days.filter(
              (day) =>
                  !day.weekend || day.open.length || day.appointments.length,
          ),
);

/** From the first hour with something in it to the last, whole hours. */
const hours = computed(() => {
    const all: Stretch[] = shown.value.flatMap((day) => [
        ...day.open,
        ...day.appointments,
    ]);
    const first = all.length ? Math.min(...all.map((s) => s.start)) : 8 * 60;
    const last = all.length
        ? Math.max(...all.map((s) => s.start + s.minutes))
        : 17 * 60;
    const from = Math.floor(first / 60);

    return Array.from(
        { length: Math.ceil(last / 60) - from },
        (_, i) => from + i,
    );
});

const height = computed(() => hours.value.length * 60 * PIXELS_PER_MINUTE);

function place(stretch: Stretch) {
    return {
        top: `${(stretch.start - hours.value[0] * 60) * PIXELS_PER_MINUTE}px`,
        height: `${stretch.minutes * PIXELS_PER_MINUTE}px`,
    };
}
</script>

<template>
    <Head title="Calendar" />

    <div class="px-4 py-6">
        <div class="flex items-start justify-between gap-4">
            <Heading :title="title" />
            <Button as-child size="lg">
                <Link :href="create({ query: { practitioner } })"
                    >New appointment</Link
                >
            </Button>
        </div>

        <PractitionerSwitch
            :practitioners="practitioners"
            :current="practitioner"
            :address="(id) => to({ view, date, practitioner: id })"
            class="mb-4"
        />

        <div class="mb-4 flex flex-wrap items-center gap-2">
            <Button as-child variant="outline" size="icon-lg">
                <Link :href="to({ view, date: previous })" aria-label="Earlier"
                    ><ChevronLeft
                /></Link>
            </Button>
            <Button as-child variant="outline" size="lg">
                <Link :href="to({ view })">Today</Link>
            </Button>
            <Button as-child variant="outline" size="icon-lg">
                <Link :href="to({ view, date: next })" aria-label="Later"
                    ><ChevronRight
                /></Link>
            </Button>

            <div class="ml-auto flex gap-2">
                <Button
                    v-for="choice in ['day', 'week'] as const"
                    :key="choice"
                    as-child
                    size="lg"
                    :variant="choice === view ? 'default' : 'outline'"
                >
                    <Link
                        :href="to({ view: choice, date })"
                        :aria-current="choice === view || undefined"
                        >{{ choice === 'day' ? 'Day' : 'Week' }}</Link
                    >
                </Button>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border bg-card">
            <div
                class="grid min-w-fit"
                :style="{
                    gridTemplateColumns: `3rem repeat(${shown.length}, minmax(5.5rem, 1fr))`,
                }"
            >
                <div class="border-b"></div>
                <Link
                    v-for="day in shown"
                    :key="day.date"
                    :href="to({ view: 'day', date: day.date })"
                    class="flex min-h-11 items-center justify-center border-b border-l text-sm font-medium"
                    :class="{ 'bg-primary text-primary-foreground': day.today }"
                    >{{ day.label }}</Link
                >

                <div class="relative" :style="{ height: `${height}px` }">
                    <span
                        v-for="(hour, i) in hours"
                        :key="hour"
                        class="absolute right-2 text-xs text-muted-foreground"
                        :class="i ? '-translate-y-1/2' : 'pt-0.5'"
                        :style="place({ start: hour * 60, minutes: 0 })"
                        >{{ hour % 12 || 12 }}
                        {{ hour < 12 ? 'AM' : 'PM' }}</span
                    >
                </div>
                <div
                    v-for="day in shown"
                    :key="day.date"
                    class="relative overflow-hidden border-l bg-muted"
                    :style="{ height: `${height}px` }"
                >
                    <div
                        v-for="open in day.open"
                        :key="open.start"
                        class="absolute inset-x-0 bg-card"
                        :style="place(open)"
                    ></div>
                    <div
                        v-for="hour in hours.slice(1)"
                        :key="hour"
                        class="absolute inset-x-0 border-t"
                        :style="place({ start: hour * 60, minutes: 0 })"
                    ></div>
                    <div
                        v-for="off in day.off"
                        :key="off.start"
                        class="absolute inset-x-0 border-y border-dashed bg-muted p-1 text-xs text-muted-foreground"
                        :style="place(off)"
                    >
                        <span class="sticky top-0">{{
                            off.note ?? 'Time off'
                        }}</span>
                    </div>
                    <Link
                        v-for="appointment in day.appointments"
                        :key="appointment.id"
                        :href="show(appointment.id)"
                        class="absolute inset-x-0.5 overflow-hidden rounded-md border border-foreground/40 bg-accent px-1.5 py-0.5 text-xs leading-snug text-accent-foreground hover:border-foreground"
                        :style="place(appointment)"
                    >
                        <span class="block truncate font-semibold">{{
                            appointment.name
                        }}</span>
                        <span class="block truncate">
                            {{ appointment.time }} ·
                            {{
                                outcomes[appointment.status] ??
                                appointment.service
                            }}
                        </span>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
