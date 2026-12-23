<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import PractitionerSwitch from '@/components/PractitionerSwitch.vue';
import { Button } from '@/components/ui/button';
import { calendar } from '@/routes/practice';
import { create } from '@/routes/practice/appointments';
import type { CalendarView, Option } from '@/types';

/** Above every view of the calendar: whose it is, which days, and the way to others. */
const { practitioner } = defineProps<{
    practitioner: number;
    practitioners: Option<number>[];
    view: CalendarView;
    date: string;
    title: string;
    previous: string;
    next: string;
}>();

const views: Record<CalendarView, string> = {
    day: 'Day',
    week: 'Week',
    month: 'Month',
};

/** This calendar, at another day or in another view. */
const to = (query: Record<string, string | number>) =>
    calendar({ query: { practitioner, ...query } });
</script>

<template>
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
                v-for="(name, choice) in views"
                :key="choice"
                as-child
                size="lg"
                :variant="choice === view ? 'default' : 'outline'"
            >
                <Link
                    :href="to({ view: choice, date })"
                    :aria-current="choice === view || undefined"
                    >{{ name }}</Link
                >
            </Button>
        </div>
    </div>
</template>
