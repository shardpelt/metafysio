<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { edit, index } from '@/routes/practice/texts';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Texts', href: index() }] },
});

defineProps<{ groups: { key: string; title: string }[] }>();
</script>

<template>
    <Head title="Texts" />

    <div class="max-w-3xl px-4 py-6">
        <Heading
            title="Texts"
            description="What the site says, apart from the lists that have a screen of their own."
        />

        <ul class="divide-y rounded-xl border bg-card">
            <li v-for="group in groups" :key="group.key">
                <Link
                    :href="edit(group.key)"
                    class="flex min-h-14 items-center px-4 py-3 font-medium hover:bg-accent"
                >
                    {{ group.title }}
                </Link>
            </li>
        </ul>
    </div>
</template>
