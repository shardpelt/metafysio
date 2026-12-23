<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { destroy, index } from '@/routes/practice/messages';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Messages', href: index() }] },
});

defineProps<{
    messages: {
        id: string;
        moment: string;
        name: string;
        reply_to: string;
        text: string;
    }[];
}>();
</script>

<template>
    <Head title="Messages" />

    <div class="max-w-2xl px-4 py-6">
        <Heading
            title="Messages"
            description="What people wrote through the site. Whoever waits longest is on top. Answer by phone or email, then remove the message."
        />

        <p v-if="messages.length === 0" class="text-muted-foreground">
            No messages.
        </p>
        <ul class="space-y-4">
            <li
                v-for="message in messages"
                :key="message.id"
                class="rounded-xl border bg-card p-5"
            >
                <h2 class="font-semibold">{{ message.name }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{ message.moment }}
                </p>
                <p class="my-3 break-words whitespace-pre-line">
                    {{ message.text }}
                </p>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <a
                        :href="`${message.reply_to.includes('@') ? 'mailto' : 'tel'}:${message.reply_to}`"
                        class="flex min-h-11 items-center break-all underline underline-offset-4"
                        >{{ message.reply_to }}</a
                    >
                    <Dialog>
                        <DialogTrigger as-child>
                            <Button size="lg" variant="outline">Remove</Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogTitle>Remove this message?</DialogTitle>
                            <DialogDescription>
                                {{ message.name }} doesn’t hear about it, and
                                you can’t undo it.
                            </DialogDescription>
                            <DialogFooter class="gap-2">
                                <DialogClose as-child>
                                    <Button size="lg" variant="secondary"
                                        >Keep it</Button
                                    >
                                </DialogClose>
                                <Form
                                    v-bind="destroy.form(message.id)"
                                    v-slot="{ processing }"
                                >
                                    <Button
                                        size="lg"
                                        variant="destructive"
                                        class="w-full"
                                        :disabled="processing"
                                        >Remove the message</Button
                                    >
                                </Form>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                </div>
            </li>
        </ul>
    </div>
</template>
