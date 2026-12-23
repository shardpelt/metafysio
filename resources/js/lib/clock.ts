import type { Stretch } from '@/types';

/** Minutes since midnight as a time: "8 AM", "12:30 PM". */
export function time(minutes: number): string {
    const hour = Math.floor(minutes / 60) % 24;
    const rest = minutes % 60;

    return `${hour % 12 || 12}${rest ? `:${String(rest).padStart(2, '0')}` : ''} ${hour < 12 ? 'AM' : 'PM'}`;
}

/** A stretch as short as it can be read: "8 AM – 12:30 PM". */
export const clock = ({ start, minutes }: Stretch): string =>
    `${time(start)} – ${time(start + minutes)}`;
