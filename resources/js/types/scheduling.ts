import type { TranslatedText } from './content';

/** One stretch of the week in which the practice can be booked. */
export type OpeningHour = {
    /** 1 is Monday, 7 is Sunday. */
    weekday: number;
    opens_at: string;
    closes_at: string;
};

/** A stretch in which it can't be booked. The times are texts, as shown on Aruba. */
export type TimeOff = {
    id: string;
    from: string;
    until: string;
    note: string | null;
};

export type Service = {
    id: string;
    name: TranslatedText;
    description: TranslatedText;
    minutes: number;
    price: string | null;
    is_published: boolean;
};
