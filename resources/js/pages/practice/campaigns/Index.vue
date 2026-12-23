<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { index } from '@/routes/practice/campaigns';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Campaigns', href: index() }] },
});

defineProps<{
    campaigns: {
        code: string;
        appointments: number;
        attended: number;
        cancelled: number;
    }[];
    example: string;
}>();
</script>

<template>
    <Head title="Campaigns" />

    <div class="max-w-3xl px-4 py-6">
        <Heading
            title="Campaigns"
            description="How many appointments each ad or post brought. Visitors aren’t followed: only the link they came through counts."
        />

        <p class="mb-6 max-w-prose">
            Give each one a name of its own, and put it behind the address in
            the ad:
            <span class="font-medium break-all">{{ example }}</span>. Use
            letters, numbers and dashes. It works for every page of the site.
        </p>

        <p v-if="campaigns.length === 0" class="text-muted-foreground">
            No appointments through an ad yet.
        </p>
        <div v-else class="overflow-x-auto rounded-xl border bg-card">
            <table class="w-full text-left">
                <thead class="text-sm text-muted-foreground">
                    <tr class="border-b">
                        <th scope="col" class="px-2 py-3 font-medium sm:px-4">
                            Campaign
                        </th>
                        <th
                            v-for="title in [
                                'Appointments',
                                'Attended',
                                'Cancelled',
                            ]"
                            :key="title"
                            scope="col"
                            class="px-2 py-3 text-right font-medium sm:px-4"
                        >
                            {{ title }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y tabular-nums">
                    <tr v-for="campaign in campaigns" :key="campaign.code">
                        <th
                            scope="row"
                            class="px-2 py-3 font-medium break-all sm:px-4"
                        >
                            {{ campaign.code }}
                        </th>
                        <td class="px-2 py-3 text-right sm:px-4">
                            {{ campaign.appointments }}
                        </td>
                        <td class="px-2 py-3 text-right sm:px-4">
                            {{ campaign.attended }}
                        </td>
                        <td class="px-2 py-3 text-right sm:px-4">
                            {{ campaign.cancelled }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
