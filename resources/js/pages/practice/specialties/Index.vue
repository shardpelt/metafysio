<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/practice/specialties';
import type { Specialty } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Specialties', href: index() }] },
});

defineProps<{ specialties: Specialty[] }>();

const mainLocale = Object.keys(usePage().props.locales)[0];
</script>

<template>
    <Head title="Specialties" />

    <div class="max-w-3xl px-4 py-6">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Specialties"
                description="What you treat. Each has a page of its own, which an ad can link to."
            />
            <Button as-child size="lg">
                <Link :href="create()">Add specialty</Link>
            </Button>
        </div>

        <p v-if="specialties.length === 0" class="text-muted-foreground">
            No specialties yet. The site shows this part once there is one.
        </p>
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li v-for="specialty in specialties" :key="specialty.id">
                <Link
                    :href="edit(specialty.id)"
                    class="flex min-h-14 items-center gap-3 px-4 py-3 hover:bg-accent"
                >
                    <span class="flex-1 font-medium">{{
                        specialty.name[mainLocale]
                    }}</span>
                    <Badge v-if="!specialty.is_published" variant="secondary">
                        Hidden
                    </Badge>
                </Link>
            </li>
        </ul>
    </div>
</template>
