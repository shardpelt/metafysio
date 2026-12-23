<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import PatientLines from '@/components/PatientLines.vue';
import PatientSearch from '@/components/PatientSearch.vue';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/practice/patients';
import type { PatientLine } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Patients', href: index() }] },
});

defineProps<{
    patients: {
        data: PatientLine[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();
</script>

<template>
    <Head title="Patients" />

    <div class="max-w-2xl px-4 py-6">
        <div class="flex flex-wrap items-start justify-between gap-x-6">
            <Heading
                title="Patients"
                description="Everyone who was treated here. Whoever only booked is in the calendar until you link them."
            />
            <Button as-child size="lg" class="mb-8">
                <Link :href="create()">New patient</Link>
            </Button>
        </div>

        <PatientSearch>
            <template #default="{ patients: found }">
                <PatientLines :patients="found" />
            </template>
            <template #empty>
                <p
                    v-if="patients.data.length === 0"
                    class="text-muted-foreground"
                >
                    Nobody yet.
                </p>
                <PatientLines v-else :patients="patients.data" />
                <div class="mt-6 flex gap-3">
                    <Button
                        v-if="patients.prev_page_url"
                        as-child
                        size="lg"
                        variant="outline"
                    >
                        <Link :href="patients.prev_page_url">Previous</Link>
                    </Button>
                    <Button
                        v-if="patients.next_page_url"
                        as-child
                        size="lg"
                        variant="outline"
                    >
                        <Link :href="patients.next_page_url">Next</Link>
                    </Button>
                </div>
            </template>
        </PatientSearch>
    </div>
</template>
