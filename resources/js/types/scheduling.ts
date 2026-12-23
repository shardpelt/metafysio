import type { TranslatedText } from './content';
import type { Question } from './intake';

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
    questions: Question[];
    questionnaire_id: string | null;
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

type Day = {
    date: string;
    label: string;
    today: boolean;
    past: boolean;
    weekend: boolean;
    open: Stretch[];
    /** The part of `open` that is only for this date. */
    extra: (Stretch & { id: string })[];
    off: (Stretch & {
        id: string;
        /** Of the whole time off, which can be longer than this day. */
        from: string;
        until: string;
        everyone: boolean;
        note: string | null;
    })[];
};

export type CalendarDay = Day & { appointments: CalendarAppointment[] };

/** A day of the month: how many come, not who. */
export type MonthDay = Day & { booked: number };

export type CalendarView = 'day' | 'week' | 'month';

/** What a list on the page of a patient shows of an appointment. */
export type AppointmentLine = {
    id: string;
    moment: string;
    service: string;
    practitioner: string;
    status: AppointmentStatus;
    /** Whether a questionnaire was filled in for it. */
    intake: boolean;
    ahead: boolean;
};
