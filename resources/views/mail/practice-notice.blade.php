<x-mail>
# {{ $title }}

{{ App\Support\PracticeClock::words($appointment->starts_at) }}, with {{ $appointment->practitioner->name }}
@if ($before)

It was with {{ $before->name }}.
@endif

<x-mail::button :url="route('practice.today')">
Open {{ config('app.name') }}
</x-mail::button>
</x-mail>
