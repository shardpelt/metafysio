/** A part of the body: App\Enums\Dossier\Region. */
export type Region =
    | 'head'
    | 'neck'
    | 'shoulder'
    | 'elbow'
    | 'hand'
    | 'chest'
    | 'upper_back'
    | 'lower_back'
    | 'abdomen'
    | 'pelvis'
    | 'hip'
    | 'thigh'
    | 'knee'
    | 'lower_leg'
    | 'foot'
    | 'whole';

export type Side = 'left' | 'right' | 'both';

/** One of the practice's own list. */
export type Complaint = { id: string; region: Region; name: string };

/** What a list or a choice shows of a course of treatment. */
export type EpisodeLine = {
    id: string;
    complaint: string;
    region: Region;
    side: Side | null;
    opened: string;
    closed: string | null;
    /** How many times they came. */
    visits: number;
    /** How many an insurer agreed to. */
    approved: number | null;
};
