import type { EpisodeLine, Region, Side } from '@/types';

export const regionNames: Record<Region, string> = {
    head: 'Head and jaw',
    neck: 'Neck',
    shoulder: 'Shoulder',
    elbow: 'Elbow and forearm',
    hand: 'Wrist and hand',
    chest: 'Chest and ribs',
    upper_back: 'Upper back',
    lower_back: 'Lower back',
    abdomen: 'Abdomen',
    pelvis: 'Pelvis',
    hip: 'Hip and groin',
    thigh: 'Thigh',
    knee: 'Knee',
    lower_leg: 'Lower leg',
    foot: 'Ankle and foot',
    whole: 'Whole body',
};

export const sideNames: Record<Side, string> = {
    left: 'left',
    right: 'right',
    both: 'both sides',
};

/** "Frozen shoulder, left" */
export const episodeTitle = ({ complaint, side }: EpisodeLine) =>
    side ? `${complaint}, ${sideNames[side]}` : complaint;

/** "3 visits", or "3 of 9 visits" when an insurer agreed to nine. */
export const episodeVisits = ({ visits, approved }: EpisodeLine) =>
    approved
        ? `${visits} of ${approved} visits`
        : `${visits} ${visits === 1 ? 'visit' : 'visits'}`;
