<?php

return [

    // The site's languages, in the order of its language menu: code => name in that language.
    // docs/recipes.md lists what a new language needs.
    'locales' => [
        'en' => 'English',
        'nl' => 'Nederlands',
        'pap' => 'Papiamento',
    ],

    // Times are stored in UTC and shown in this timezone. Aruba has no summer time.
    'timezone' => 'America/Aruba',

    'currency' => 'AWG',

    // After this long without a touch the practice side asks for the password or passkey again.
    'lock_minutes' => 10,

    'booking' => [
        // Closed until everything is there that real appointments need: docs/ROADMAP.md, the gate of M2.
        'open' => (bool) env('BOOKING_OPEN', false),

        // Which starts are free: docs/design/booking.md, "Free times".
        'step_minutes' => 15,
        'notice_hours' => 4,
        'days_ahead' => 60,

        // Until how long before the visit the booker can move or cancel it. After that it goes by phone.
        'change_hours' => 24,

        // How long before the visit the reminder goes out. A little more than the line above, so that whoever
        // remembers then that they can't come still has time to say so.
        'remind_hours' => 26,
    ],

    // Who gets an email when something goes wrong in the app: the owner. Empty sends none.
    'errors_to' => env('ERRORS_TO'),

    // Encrypts health data, apart from APP_KEY (docs/adr/0006).
    'records_key' => env('RECORDS_KEY'),

];
