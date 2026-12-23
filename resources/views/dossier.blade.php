{{-- A patient's whole dossier as one file, for the patient (App\Http\Controllers\Practice\PatientExportController).
     A test holds that every field about a person is in it. --}}
@use(App\Support\PracticeClock)

@php
    $day = fn ($date) => $date?->isoFormat('D MMMM YYYY');
    $moment = fn ($time) => PracticeClock::local($time)->isoFormat('D MMMM YYYY, LT');
@endphp

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Dossier</title>
        <style>
            body { max-width: 44rem; margin: 2rem auto; padding: 0 1rem; font: 1rem/1.5 system-ui, sans-serif; color: #111 }
            h2 { margin: 2.5rem 0 0.5rem; border-bottom: 2px solid }
            h3 { margin: 1.5rem 0 0.25rem }
            dl { margin: 0 }
            dt { margin-top: 0.5rem; color: #555 }
            dd { margin: 0; white-space: pre-line; overflow-wrap: anywhere }
            section { break-inside: avoid }
        </style>
    </head>
    <body>
        <h1>{{ $patient->name }}</h1>
        <p>Everything that {{ config('app.name') }} keeps about this patient, on {{ $moment(now()) }}.</p>

        <h2>Details</h2>
        <x-details :details="[
            'Date of birth' => $day($patient->date_of_birth),
            'Phone' => $patient->phone,
            'Email' => $patient->email,
            'Parent or guardian' => $patient->guardian_name,
            'Their phone' => $patient->guardian_phone,
            'Language' => config('practice.locales')[$patient->locale] ?? $patient->locale,
        ]" />

        @if ($episodes->isNotEmpty())
            <h2>Episodes</h2>
        @endif
        @foreach ($episodes as $episode)
            <section>
                <h3>{{ $episode->complaint->name }}</h3>
                <x-details :details="[
                    'Region' => Str::headline($episode->complaint->region->value),
                    'Side' => $episode->side?->value,
                    'From' => $day($episode->opened_on),
                    'Closed on' => $day($episode->closed_on),
                    'Diagnosis' => $episode->diagnosis,
                    'Referred by' => $episode->referral,
                    'Approved visits' => $episode->approved_visits,
                    'Visits' => $episode->visits,
                ]" />
            </section>
        @endforeach

        @if ($appointments->isNotEmpty())
            <h2>Appointments</h2>
        @endif
        @foreach ($appointments as $appointment)
            <section>
                <h3>{{ $moment($appointment->starts_at) }}</h3>
                <x-details :details="[
                    'What' => $appointment->service->name.', '.$appointment->minutes().' min',
                    'With' => $appointment->practitioner->name,
                    'Price' => $appointment->price === null ? null : config('practice.currency').' '.$appointment->price,
                    'Status' => $appointment->status->value,
                    'Episode' => $appointment->episode?->complaint->name,
                    'Name given at booking' => $appointment->name,
                    'Date of birth given at booking' => $day($appointment->date_of_birth),
                    'Phone given at booking' => $appointment->phone,
                    'Email given at booking' => $appointment->email,
                    'Parent or guardian given at booking' => $appointment->guardian_name,
                    'Their phone given at booking' => $appointment->guardian_phone,
                    'Came through the ad' => $appointment->campaign,
                ]" />
                @foreach (array_filter([
                    'Answers at booking' => $appointment->answers,
                    $appointment->intake ? "{$appointment->intake->name}, filled in on {$moment($appointment->intake->created_at)}" : '' => $appointment->intake?->answers,
                ]) as $title => $answers)
                    <h4>{{ $title }}</h4>
                    <dl>
                        @foreach ($answers as ['question' => $question, 'answer' => $answer])
                            <dt>{{ $question }}</dt>
                            <dd>{{ $answer }}</dd>
                        @endforeach
                    </dl>
                @endforeach
            </section>
        @endforeach
    </body>
</html>
