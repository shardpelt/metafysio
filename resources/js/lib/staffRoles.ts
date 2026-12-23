import type { StaffRole } from '@/types';

/** What each role is called on screen, and what it opens. */
export const staffRoles: Record<StaffRole, { name: string; opens: string }> = {
    lead: {
        name: 'Main practitioner',
        opens: 'Everything: also the site, and who can log in.',
    },
    practitioner: {
        name: 'Practitioner',
        opens: 'The calendar, appointments and messages. Not the site or the staff.',
    },
    owner: {
        name: 'Maintainer of the app',
        opens: 'The site: texts, services, specialties and campaigns. Nothing about patients.',
    },
};
