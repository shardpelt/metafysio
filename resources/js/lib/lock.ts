import { ref } from 'vue';

/** Whether LockScreen.vue covers the page. */
export const locked = ref(false);

export function lock(): void {
    locked.value = true;
}
