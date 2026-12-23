/** Someone opened a page with people's data on it, or changed something about a person. */
export type AuditLine = {
    id: number;
    moment: string;
    /** Null is the booker, or the app by itself. */
    who: string | null;
    action: 'opened' | 'made' | 'changed' | 'removed';
    /** Of the page that was opened. */
    address: string | null;
    subject_type:
        | 'appointments'
        | 'episodes'
        | 'intakes'
        | 'messages'
        | 'patients'
        | null;
    subject_id: string | null;
    /** The names of what was changed. */
    fields: string[] | null;
};
