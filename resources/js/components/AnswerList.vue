<script setup lang="ts">
/** What someone answered to the practice's own questions, in the words they read. */
defineProps<{ answers: { question: string; answer: string }[] }>();
</script>

<template>
    <dl class="space-y-3">
        <div v-for="({ question, answer }, i) in answers" :key="i">
            <dt class="text-muted-foreground">{{ question }}</dt>
            <dd class="break-words whitespace-pre-line">{{ answer }}</dd>
        </div>
    </dl>
</template>
