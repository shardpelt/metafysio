<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { today } from '@/routes/practice';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Today', href: today() }] },
});

defineProps<{ date: string }>();
</script>

<template>
    <Head title="Today" />

    <div class="px-4 py-6">
        <Heading :title="date" description="No appointments today." />
    </div>
</template>
