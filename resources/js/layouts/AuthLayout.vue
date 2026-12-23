<script setup lang="ts">
import { Toaster } from '@/components/ui/sonner';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10"
    >
        <div class="flex w-full max-w-sm flex-col gap-8">
            <div class="flex flex-col items-center gap-4">
                <!-- A plain link: the site is Blade, which an Inertia visit can't open. -->
                <a :href="home().url">
                    <img
                        src="/mark.webp"
                        alt=""
                        class="size-14 object-contain"
                    />
                    <span class="sr-only">{{ $page.props.name }}</span>
                </a>
                <div class="space-y-2 text-center">
                    <h1 class="text-xl font-medium">{{ title }}</h1>
                    <p class="text-center text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
            </div>
            <slot />
        </div>
        <Toaster />
    </div>
</template>
