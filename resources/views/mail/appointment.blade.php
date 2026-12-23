@use(App\Enums\Scheduling\AppointmentChange)
@use(App\Support\AppointmentLink)
@use(App\Support\PracticeClock)
<x-mail>
# {{ $title }}

@if ($change === AppointmentChange::Cancelled)
{{ __('It was on :moment. You don’t have to do anything else.', ['moment' => PracticeClock::words($appointment->starts_at)]) }}

<x-mail::button :url="route('booking.services.index')">
{{ __('Book a session') }}
</x-mail::button>
@else
**{{ Str::ucfirst(PracticeClock::words($appointment->starts_at)) }}** ({{ __('Aruba time') }})

{{ __('With :name', ['name' => $appointment->practitioner->name]) }} · {{ __(':minutes min', ['minutes' => $appointment->minutes()]) }}@if ($appointment->price !== null) · {{ __('about :price', ['price' => Number::currency($appointment->price)]) }}@endif


@if (filled($address))
{!! nl2br(e($address)) !!}

@endif
@if ($appointment->isChangeable())
{{ __('You can move or cancel it yourself until :moment.', ['moment' => PracticeClock::words($appointment->deadline())]) }}
@else
{{ __('This is soon, so moving or cancelling it goes by phone.') }}
@endif

@if ($appointment->awaitsIntake())
{{ __('We have a few questions for you before your visit. They are on the page of your appointment.') }}

@endif
<x-mail::button :url="AppointmentLink::to('show', $appointment, app()->getLocale())">
{{ __('See your appointment') }}
</x-mail::button>
@endif
</x-mail>
