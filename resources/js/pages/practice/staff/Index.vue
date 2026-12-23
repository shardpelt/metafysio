<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { staffRoles } from '@/lib/staffRoles';
import { create, edit, index } from '@/routes/practice/staff';
import type { Staff } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Staff', href: index() }] },
});

defineProps<{
    /** Ready: the second factor is on, without which the practice stays closed. */
    staff: (Staff & { is_ready: boolean })[];
}>();
</script>

<template>
    <Head title="Staff" />

    <div class="max-w-3xl px-4 py-6">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Staff"
                description="Who can log in, and what they can open."
            />
            <Button as-child size="lg">
                <Link :href="create()">Add someone</Link>
            </Button>
        </div>

        <ul class="divide-y rounded-xl border bg-card">
            <li v-for="person in staff" :key="person.id">
                <Link
                    :href="edit(person.id)"
                    class="flex min-h-14 items-center gap-3 px-4 py-3 hover:bg-accent"
                >
                    <span class="flex-1">
                        <span class="block font-medium">{{ person.name }}</span>
                        <span class="text-sm text-muted-foreground">
                            {{ staffRoles[person.role].name }}
                        </span>
                    </span>
                    <Badge v-if="!person.is_active" variant="secondary"
                        >Switched off</Badge
                    >
                    <Badge v-else-if="!person.is_ready" variant="secondary"
                        >Has not logged in yet</Badge
                    >
                </Link>
            </li>
        </ul>
    </div>
</template>
