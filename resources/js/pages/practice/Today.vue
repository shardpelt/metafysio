<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { today } from '@/routes/practice';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Today', href: today() }] },
});

defineProps<{
    date: string;
    toCall: {
        id: string;
        moment: string;
        cancelled: boolean;
        name: string;
        phone: string | null;
    }[];
}>();
</script>

<template>
    <Head title="Today" />

    <div class="px-4 py-6">
        <Alert
            v-if="toCall.length"
            variant="destructive"
            class="mb-8 max-w-2xl"
        >
            <AlertTitle>
                These people did not get our last email. Please call them.
            </AlertTitle>
            <AlertDescription>
                <ul>
                    <li
                        v-for="appointment in toCall"
                        :key="appointment.id"
                        class="flex flex-wrap items-center gap-x-3"
                    >
                        <span>
                            {{ appointment.moment
                            }}{{ appointment.cancelled ? ' (cancelled)' : '' }}:
                            {{ appointment.name }}
                        </span>
                        <a
                            v-if="appointment.phone"
                            :href="`tel:${appointment.phone}`"
                            class="flex min-h-11 items-center underline underline-offset-4"
                        >
                            {{ appointment.phone }}
                        </a>
                    </li>
                </ul>
            </AlertDescription>
        </Alert>

        <Heading :title="date" description="No appointments today." />
    </div>
</template>
