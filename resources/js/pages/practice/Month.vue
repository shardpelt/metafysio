<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CalendarBar from '@/components/CalendarBar.vue';
import DayPlanner from '@/components/DayPlanner.vue';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { clock } from '@/lib/clock';
import { calendar } from '@/routes/practice';
import type { CalendarView, MonthDay, Option } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendar', href: calendar() }] },
});

const { days } = defineProps<{
    /** Whose calendar this is. */
    practitioner: number;
    practitioners: Option<number>[];
    view: CalendarView;
    date: string;
    title: string;
    previous: string;
    next: string;
    /** Whole weeks, from a Monday. */
    days: MonthDay[];
    /** Whether whoever looks may block days and open extra hours here. */
    canPlan: boolean;
}>();

/** The date of the day that is open to change. The day itself comes from the page, so it shows what was just changed. */
const chosen = ref<string>();
const day = computed(() => days.find(({ date }) => date === chosen.value));

const isWholeDay = ({ minutes }: { minutes: number }) => minutes >= 24 * 60 - 1;
</script>

<template>
    <Head title="Calendar" />

    <div class="px-4 py-6">
        <CalendarBar
            :practitioner="practitioner"
            :practitioners="practitioners"
            :view="view"
            :date="date"
            :title="title"
            :previous="previous"
            :next="next"
        />

        <p v-if="canPlan" class="mb-4 text-sm text-muted-foreground">
            Tap a day to block it, or to open extra hours. What is the same
            every week is under Opening hours.
        </p>

        <div class="overflow-x-auto rounded-xl border bg-card">
            <div class="grid min-w-176 grid-cols-7">
                <div
                    v-for="{ date: weekday, label } in days.slice(0, 7)"
                    :key="weekday"
                    class="border-b p-2 text-center text-sm font-medium"
                >
                    {{ label.split(' ')[0] }}
                </div>
                <component
                    :is="canPlan ? 'button' : Link"
                    v-for="item in days"
                    :key="item.date"
                    :type="canPlan ? 'button' : undefined"
                    :href="
                        canPlan
                            ? undefined
                            : calendar({
                                  query: {
                                      practitioner,
                                      view: 'day',
                                      date: item.date,
                                  },
                              })
                    "
                    class="-mt-px -ml-px flex min-h-24 flex-col items-start gap-1 border-t border-l p-2 text-left text-xs hover:bg-accent focus-visible:outline-2 focus-visible:-outline-offset-2"
                    :class="{
                        'bg-muted':
                            !item.open.length || item.off.some(isWholeDay),
                        'text-muted-foreground':
                            item.past ||
                            item.date.slice(0, 7) !== date.slice(0, 7),
                    }"
                    @click="canPlan && (chosen = item.date)"
                >
                    <span class="sr-only">{{ item.label }}</span>
                    <span
                        aria-hidden="true"
                        class="flex size-6 items-center justify-center rounded-full text-sm font-semibold"
                        :class="{
                            'bg-primary text-primary-foreground': item.today,
                        }"
                        >{{ Number(item.date.slice(8)) }}</span
                    >
                    <template v-if="!item.off.some(isWholeDay)">
                        <span
                            v-for="open in item.open"
                            :key="open.start"
                            :class="{ 'font-semibold': item.extra.length }"
                            >{{ clock(open) }}</span
                        >
                    </template>
                    <span
                        v-for="off in item.off"
                        :key="off.id"
                        class="rounded-sm border border-dashed border-foreground/40 px-1"
                    >
                        {{ off.note ?? 'Time off'
                        }}<template v-if="!isWholeDay(off)"
                            >, {{ clock(off) }}</template
                        >
                    </span>
                    <span
                        v-if="item.booked"
                        class="mt-auto rounded-sm border border-foreground/40 bg-accent px-1 font-semibold text-accent-foreground"
                        >{{ item.booked }} booked</span
                    >
                </component>
            </div>
        </div>

        <Dialog
            :open="day !== undefined"
            @update:open="(open) => open || (chosen = undefined)"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto">
                <DayPlanner
                    v-if="day"
                    :key="day.date"
                    :day="day"
                    :practitioner="practitioner"
                    :alone="practitioners.length === 1"
                    @done="chosen = undefined"
                />
            </DialogContent>
        </Dialog>
    </div>
</template>
