<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { regionNames } from '@/lib/dossier';
import { create, edit, index } from '@/routes/practice/complaints';
import type { Complaint, Region } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Complaints', href: index() }] },
});

const { regions, complaints } = defineProps<{
    regions: Region[];
    complaints: (Complaint & { is_hidden: boolean })[];
}>();

const lists = regions
    .map((region) => ({
        region,
        complaints: complaints.filter((one) => one.region === region),
    }))
    .filter((list) => list.complaints.length > 0);
</script>

<template>
    <Head title="Complaints" />

    <div class="max-w-3xl px-4 py-6">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Complaints"
                description="What practitioners choose from when they open an episode. Visitors never see it."
            />
            <Button as-child size="lg">
                <Link :href="create()">Add complaint</Link>
            </Button>
        </div>

        <p v-if="lists.length === 0" class="text-muted-foreground">
            No complaints yet. An episode needs one.
        </p>
        <section v-for="list in lists" :key="list.region" class="mb-8">
            <h2 class="mb-3 font-semibold">{{ regionNames[list.region] }}</h2>
            <ul class="divide-y rounded-xl border bg-card">
                <li v-for="complaint in list.complaints" :key="complaint.id">
                    <Link
                        :href="edit(complaint.id)"
                        class="flex min-h-12 items-center gap-3 px-4 py-2 hover:bg-accent"
                    >
                        <span class="flex-1">{{ complaint.name }}</span>
                        <Badge v-if="complaint.is_hidden" variant="secondary"
                            >Hidden</Badge
                        >
                    </Link>
                </li>
            </ul>
        </section>
    </div>
</template>
