<script setup lang="ts">
import { computed, ref } from 'vue';
import BodyChart from '@/components/BodyChart.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { regionNames } from '@/lib/dossier';
import type { Complaint, Region } from '@/types';

/** Tap a region on the body, type a few letters, tap the complaint. */
const { complaints, chosen } = defineProps<{
    regions: Region[];
    /** The most common first. */
    complaints: Complaint[];
    /** The id of the one it has. */
    chosen?: string;
}>();

const complaint = ref(chosen);
const region = ref<Region | ''>(
    complaints.find(({ id }) => id === chosen)?.region ?? '',
);
const letters = ref('');

/** Without minding capitals or accents. */
const plain = (text: string) =>
    text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

/** 0 when the name starts with the letters, 1 when another word does, 2 when they are inside one, 3 when nowhere. */
const distance = (name: string, sought: string) => {
    const at = [
        name.startsWith(sought),
        ` ${name}`.includes(` ${sought}`),
        name.includes(sought),
    ].indexOf(true);

    return at === -1 ? 3 : at;
};

const matches = computed(() => {
    const sought = plain(letters.value.trim());

    return (
        complaints
            .map((one) => ({
                ...one,
                distance: distance(plain(one.name), sought),
            }))
            .filter(
                ({ id, region: where, distance }) =>
                    // What was chosen stays in sight, or it would be sent unseen.
                    id === complaint.value ||
                    ((!region.value || where === region.value) && distance < 3),
            )
            // Those that are as near keep their order: the most common first.
            .sort((a, b) => a.distance - b.distance)
    );
});
</script>

<template>
    <fieldset class="grid items-start gap-6 lg:grid-cols-2">
        <legend class="sr-only">Complaint</legend>
        <BodyChart v-model="region" />
        <div class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid content-start gap-2">
                    <Label for="region">Region</Label>
                    <select
                        id="region"
                        v-model="region"
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Everywhere</option>
                        <option
                            v-for="value in regions"
                            :key="value"
                            :value="value"
                        >
                            {{ regionNames[value] }}
                        </option>
                    </select>
                </div>
                <div class="grid content-start gap-2">
                    <Label for="letters">Complaint</Label>
                    <Input
                        id="letters"
                        v-model="letters"
                        type="search"
                        autocomplete="off"
                        placeholder="Type a few letters"
                        @keydown.enter.prevent
                    />
                </div>
            </div>

            <p v-if="matches.length === 0" class="text-muted-foreground">
                Not in the list. The main practitioner can add it under
                Complaints.
            </p>
            <div
                v-else
                class="max-h-[27rem] divide-y overflow-y-auto rounded-xl border bg-card"
            >
                <label
                    v-for="{ id, name, region: where } in matches"
                    :key="id"
                    class="flex min-h-12 items-center gap-3 px-4 py-2"
                >
                    <input
                        v-model="complaint"
                        type="radio"
                        name="complaint_id"
                        :value="id"
                        required
                        class="size-5 shrink-0 accent-foreground"
                    />
                    <span class="flex-1">{{ name }}</span>
                    <span
                        v-if="!region"
                        class="text-sm text-muted-foreground"
                        >{{ regionNames[where] }}</span
                    >
                </label>
            </div>
        </div>
    </fieldset>
</template>
