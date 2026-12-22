<?php

// Who may know about what: docs/ARCHITECTURE.md, "Surfaces" and "Areas". An area that does not exist
// yet is guarded from the day it does.

/** @return list<string> the namespaces of these areas */
function areas(string ...$areas): array
{
    return array_merge(...array_map(fn (string $area) => ["App\\Models\\{$area}", "App\\Actions\\{$area}"], $areas));
}

arch()->preset()->php();
arch()->preset()->security();
arch()->preset()->laravel();

arch('the public site knows nothing about patients')
    ->expect('App\Http\Controllers\Site')
    ->not->toUse(areas('Patients', 'Intake', 'Dossier', 'Records'));

arch('booking cannot tell whether someone is a patient')
    ->expect('App\Http\Controllers\Booking')
    ->not->toUse(areas('Patients', 'Dossier', 'Records'));

arch('emails carry no health information')
    ->expect(['App\Mail', 'App\Notifications'])
    ->not->toUse(areas('Intake', 'Dossier'));
