<x-mail>
# {{ $title }}

{{ App\Support\PracticeClock::words($appointment->starts_at) }}

<x-mail::button :url="route('practice.today')">
Open {{ config('app.name') }}
</x-mail::button>
</x-mail>
