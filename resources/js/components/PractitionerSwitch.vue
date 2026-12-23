<script setup lang="ts">
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import type { Option } from '@/types';

/** Whose page this is, with the way to those of the others. Not there while there is only one. */
defineProps<{
    practitioners: Option<number>[];
    current: number;
    address: (practitioner: number) => NonNullable<InertiaLinkProps['href']>;
}>();
</script>

<template>
    <nav
        v-if="practitioners.length > 1"
        aria-label="Practitioner"
        class="flex flex-wrap gap-2"
    >
        <Button
            v-for="{ id, name } in practitioners"
            :key="id"
            as-child
            size="lg"
            :variant="id === current ? 'default' : 'outline'"
        >
            <Link
                :href="address(id)"
                :aria-current="id === current || undefined"
                >{{ name }}</Link
            >
        </Button>
    </nav>
</template>
