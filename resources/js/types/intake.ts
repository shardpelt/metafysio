import type { TranslatedText } from './content';

/** A question of the practice's own, on a booking form or in a questionnaire. */
export type Question = {
    text: TranslatedText;
    kind: 'line' | 'text' | 'yes_no' | 'choice' | 'choices';
    required: boolean;
    /** To choose from, one on each line. */
    options: TranslatedText;
    /** Only asked after this answer to the nearest question above that is always asked. */
    when: string | null;
};

/** Questions for whoever booked a service, to answer before the visit. */
export type Questionnaire = {
    id: string;
    name: string;
    questions: Question[];
};
