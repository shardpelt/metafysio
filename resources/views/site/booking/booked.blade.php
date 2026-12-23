{{-- Whoever has the link can open this page, so it says nothing about who comes. --}}
@php($title = session('moved') ? __('Your appointment has moved') : __('Your appointment is booked'))

<x-site.layout :title="$title.' · '.config('app.name')" :$languages>
    <div class="mx-auto max-w-2xl px-5 pt-10">
        @if (session('limited'))
            <x-site.notice class="mb-8">{{ __('Several appointments were made or moved just now. Please call or send a message, or try again in an hour.') }}</x-site.notice>
        @endif

        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ $title }}</h1>
        <x-site.appointment
            :service="$appointment->service"
            :practitioner="$appointment->practitioner"
            :start="$appointment->starts_at"
            :minutes="$appointment->minutes()"
            :price="$appointment->price"
            class="mt-6"
        />
        <a href="{{ App\Support\AppointmentLink::to('calendar', $appointment, app()->getLocale()) }}" class="mt-5 flex min-h-12 items-center justify-center rounded-xl border border-foreground px-6 font-semibold">{{ __('Put it in your calendar') }}</a>

        @if (session('answered'))
            <p role="status" class="mt-8 rounded-2xl border-2 border-teal bg-card p-5 font-semibold">{{ __('Thank you. We have your answers.') }}</p>
        @elseif (session('answered_before') && $appointment->intake)
            <p role="status" class="mt-8 rounded-2xl border-2 border-teal bg-card p-5 font-semibold">{{ __('We already have the answers that were sent first, and those stay. Tell us at your visit what is different.') }}</p>
        @elseif ($appointment->awaitsIntake())
            <h2 class="mt-10 text-2xl font-black tracking-tight">{{ __('A few questions before your visit') }}</h2>
            <p class="mt-2">{{ __('Your answers help us prepare. Only the people who treat you read them.') }}</p>
            <a href="{{ App\Support\AppointmentLink::to('intake', $appointment, app()->getLocale()) }}" class="mt-5 flex min-h-12 items-center justify-center rounded-xl bg-primary px-6 font-semibold text-primary-foreground">{{ __('Answer the questions') }}</a>
        @endif

        <h2 class="mt-10 text-2xl font-black tracking-tight">{{ __('Can’t make it after all?') }}</h2>
        @if ($appointment->isChangeable())
            <p class="mt-2">{{ __('You can move or cancel it yourself until :moment.', ['moment' => App\Support\PracticeClock::words($appointment->deadline())]) }}</p>
            <a href="{{ App\Support\AppointmentLink::to('edit', $appointment, app()->getLocale()) }}" class="mt-5 flex min-h-12 items-center justify-center rounded-xl border border-foreground px-6 font-semibold">{{ __('Choose another time') }}</a>
            <details class="mt-3 rounded-xl border border-foreground">
                <summary class="flex min-h-12 cursor-pointer items-center justify-center px-6 font-semibold">{{ __('Cancel the appointment') }}</summary>
                <form method="post" action="{{ $languages[app()->getLocale()] }}" class="px-5 pb-5">
                    @csrf
                    @method('delete')
                    <p>{{ __('Then someone else can take this time. You can’t undo it.') }}</p>
                    <button class="mt-4 min-h-12 w-full rounded-xl bg-destructive px-6 font-semibold text-white">{{ __('Yes, cancel it') }}</button>
                </form>
            </details>
        @else
            <p class="mt-2 text-lg">{{ __('Please call or send a message.') }}</p>
        @endif

        <x-site.contact />
    </div>
</x-site.layout>
