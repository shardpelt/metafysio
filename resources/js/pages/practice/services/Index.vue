<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/practice/services';
import type { Service } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Services', href: index() }] },
});

defineProps<{ services: Service[] }>();

const mainLocale = Object.keys(usePage().props.locales)[0];
</script>

<template>
    <Head title="Services" />

    <div class="max-w-3xl px-4 py-6">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Services"
                description="What visitors see on the site, with its length and price."
            />
            <Button as-child size="lg">
                <Link :href="create()">Add service</Link>
            </Button>
        </div>

        <p v-if="services.length === 0" class="text-muted-foreground">
            No services yet. The site shows this part once there is one.
        </p>
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li v-for="service in services" :key="service.id">
                <Link
                    :href="edit(service.id)"
                    class="flex min-h-14 items-center gap-3 px-4 py-3 hover:bg-accent"
                >
                    <span class="flex-1 font-medium">{{
                        service.name[mainLocale]
                    }}</span>
                    <Badge v-if="!service.is_published" variant="secondary">
                        Hidden
                    </Badge>
                    <span class="text-sm text-muted-foreground">
                        {{ service.minutes }} min
                        <template v-if="service.price !== null">
                            · AWG {{ service.price }}
                        </template>
                    </span>
                </Link>
            </li>
        </ul>
    </div>
</template>
