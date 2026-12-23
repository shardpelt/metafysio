<?php

namespace App\Enums;

/**
 * What a login of the practice side may open. The gates in AppServiceProvider say what each one means.
 */
enum StaffRole: string
{
    /** The boss of the practice, who treats patients too: opens everything. */
    case Lead = 'lead';

    /** Treats patients, and has nothing to say about the site or the other staff. */
    case Practitioner = 'practitioner';

    /** Whoever maintains this app (CONTEXT.md): the site, and nothing about patients. */
    case Owner = 'owner';
}
