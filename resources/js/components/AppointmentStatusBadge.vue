<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import type { AppointmentStatus } from '@/types';

/** Says nothing about one that is simply booked: that is what nearly all are. */
defineProps<{ status: AppointmentStatus }>();
</script>

<template>
    <Badge v-if="status === 'attended'" variant="secondary">Attended</Badge>
    <Badge v-else-if="status === 'missed'" variant="outline">Missed</Badge>
    <Badge v-else-if="status === 'cancelled'" variant="outline"
        >Cancelled</Badge
    >
</template>
