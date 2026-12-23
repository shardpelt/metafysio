/** Enough to recognise a patient in a list. */
export type PatientLine = { id: string; name: string; born: string };

/** Who someone is and how to reach them, as staff fill it in. */
export type Person = {
    name: string;
    phone: string | null;
    email: string | null;
    locale: string;
    date_of_birth: string | null;
    guardian_name: string | null;
    guardian_phone: string | null;
};
