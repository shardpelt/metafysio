<?php

return [

    // The site's languages, in the order of its language menu: code => name in that language.
    // docs/recipes.md lists what a new language needs.
    'locales' => [
        'en' => 'English',
        'nl' => 'Nederlands',
    ],

    // Times are stored in UTC and shown in this timezone. Aruba has no summer time.
    'timezone' => 'America/Aruba',

    'currency' => 'AWG',

    // Encrypts health data, apart from APP_KEY (docs/adr/0006).
    'records_key' => env('RECORDS_KEY'),

];
