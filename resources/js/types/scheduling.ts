import type { TranslatedText } from './content';

/** Something to choose from a list. */
export type Option<Id = string> = { id: Id; name: string };

/** An appointment that someone has to look at, with when it is. */
export type AppointmentLink = { id: string; moment: string; name: string };

/** One stretch of the week in which a practitioner can be booked. */
export type OpeningHour = {
    /** 1 is Monday, 7 is Sunday. */
    weekday: number;
    opens_at: string;
    closes_at: string;
};

/** A stretch in which a practitioner, or everyone, can't be booked. The times are texts, as shown on Aruba. */
export type TimeOff = {
    id: string;
    from: string;
    until: string;
    everyone: boolean;
    note: string | null;
    /** Appointments to move or cancel. */
    inTheWay: AppointmentLink[];
};

export type Service = {
    id: string;
    name: TranslatedText;
    description: TranslatedText;
    minutes: number;
    price: string | null;
    is_published: boolean;
};

export type AppointmentStatus = 'booked' | 'cancelled' | 'attended' | 'missed';

/** A part of a day, in minutes. The start counts from midnight on Aruba. */
export type Stretch = { start: number; minutes: number };

/** An appointment in the calendar: enough to recognise it. */
export type CalendarAppointment = Stretch & {
    id: string;
    time: string;
    name: string;
    service: string;
    status: AppointmentStatus;
};

export type CalendarDay = {
    date: string;
    label: string;
    today: boolean;
    weekend: boolean;
    appointments: CalendarAppointment[];
    open: Stretch[];
    off: (Stretch & { note: string | null })[];
};
