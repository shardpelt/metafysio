<script setup lang="ts">
import { regionNames } from '@/lib/dossier';
import type { Region } from '@/types';

/**
 * The body from the front and from the back, to tap a region on. For a mouse and a finger only: it is always next to
 * a list of the same regions, which also has the whole body, for a keyboard and a screen reader.
 */
const region = defineModel<Region | ''>({ required: true });

/** Around the middle of a figure. What the body has two of is drawn once, and mirrored. */
const paired: [Region, string][] = [
    ['hip', 'M30 228H42C49 246 53 268 54 292H4L15 284Z'],
    ['thigh', 'M4 294H54C54 326 49 354 45 380H14C10 350 5 320 4 294Z'],
    ['knee', 'M14 382H45C46 398 45 412 44 426H16C14 412 13 398 14 382Z'],
    ['lower_leg', 'M16 428H44C47 455 40 485 37 512H20C18 485 12 455 16 428Z'],
    [
        'foot',
        'M20 514H37C39 526 44 540 46 550C44 558 22 558 18 552C16 542 19 526 20 514Z',
    ],
    [
        'hand',
        'M80 261L96 258C104 268 106 285 102 304C98 314 88 314 84 304C80 290 78 275 80 261Z',
    ],
    [
        'elbow',
        'M62 182L82 178C88 200 92 225 96 256L80 259C74 235 66 210 62 182Z',
    ],
    ['shoulder', 'M49 94C64 95 74 106 76 124L82 176L62 180L52 130Z'],
];
const middle = (chest: Region, belly: Region): [Region, string][] => [
    ['pelvis', 'M-28 228H28L13 284H-13Z'],
    [belly, 'M-42 174H42C38 195 38 210 41 226H-41C-38 210 -38 195 -42 174Z'],
    [chest, 'M-47 94H47C51 120 48 150 42 172H-42C-48 150 -51 120 -47 94Z'],
    [
        'head',
        'M0 4C17 4 26 16 26 34C26 50 15 66 0 66C-15 66 -26 50 -26 34C-26 16 -17 4 0 4Z',
    ],
    [
        'neck',
        'M-14 66C-6 70 6 70 14 66C14 78 22 85 46 92H-46C-22 85 -14 78 -14 66Z',
    ],
];

const figures = [
    { name: 'Front', x: 117, shapes: middle('chest', 'abdomen') },
    { name: 'Back', x: 351, shapes: middle('upper_back', 'lower_back') },
].map(({ name, x, shapes }) => ({
    name,
    x,
    shapes: [
        ...paired.flatMap(([where, path]) => [
            { where, path, mirrored: false },
            { where, path, mirrored: true },
        ]),
        ...shapes.map(([where, path]) => ({ where, path, mirrored: false })),
    ],
}));
</script>

<template>
    <svg
        viewBox="0 0 468 590"
        aria-hidden="true"
        class="mx-auto w-full max-w-[29.25rem] touch-manipulation select-none"
    >
        <g
            v-for="{ name, x, shapes } in figures"
            :key="name"
            :transform="`translate(${x} 0)`"
        >
            <!-- First a wide edge that nobody sees, for a finger. What is drawn lies on top, so what is seen is what is tapped. -->
            <template v-for="layer in ['edge', 'drawing']" :key="layer">
                <path
                    v-for="{ where, path, mirrored } in shapes"
                    :key="`${where}${mirrored}`"
                    :d="path"
                    :transform="mirrored ? 'scale(-1 1)' : undefined"
                    class="cursor-pointer"
                    :class="
                        layer === 'edge'
                            ? 'fill-transparent stroke-transparent stroke-[34]'
                            : where === region
                              ? 'fill-ring'
                              : 'fill-muted-foreground/30 hover:fill-muted-foreground/50'
                    "
                    @click="region = where === region ? '' : where"
                >
                    <title>{{ regionNames[where] }}</title>
                </path>
            </template>
            <text
                y="582"
                text-anchor="middle"
                class="fill-muted-foreground text-sm"
            >
                {{ name }}
            </text>
        </g>
    </svg>
</template>
