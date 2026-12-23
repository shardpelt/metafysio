<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/practice/questionnaires';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Questionnaires', href: index() }] },
});

defineProps<{
    questionnaires: {
        id: string;
        name: string;
        /** How many. */
        questions: number;
        /** Which send it. */
        services: string[];
    }[];
}>();
</script>

<template>
    <Head title="Questionnaires" />

    <div class="max-w-3xl px-4 py-6">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Questionnaires"
                description="What you want to know before a visit. Choose at a service which one goes with it; the booker gets it with the confirmation."
            />
            <Button as-child size="lg">
                <Link :href="create()">Add questionnaire</Link>
            </Button>
        </div>

        <p v-if="questionnaires.length === 0" class="text-muted-foreground">
            No questionnaires yet.
        </p>
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="{ id, name, questions, services } in questionnaires"
                :key="id"
            >
                <Link
                    :href="edit(id)"
                    class="flex min-h-14 flex-wrap items-center justify-between gap-x-6 px-4 py-3 hover:bg-accent"
                >
                    <span class="font-medium">{{ name }}</span>
                    <span class="text-sm text-muted-foreground">
                        {{ questions }}
                        {{ questions === 1 ? 'question' : 'questions' }} ·
                        {{
                            services.length > 0
                                ? services.join(', ')
                                : 'not with any service'
                        }}
                    </span>
                </Link>
            </li>
        </ul>
    </div>
</template>
