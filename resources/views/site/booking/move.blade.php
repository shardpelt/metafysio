{{-- All free times, or the one that was chosen, to say yes to. --}}
@php
    $title = $start ? __('Move to this time?') : __('Choose another time');
    $address = App\Support\AppointmentLink::to('edit', $appointment, app()->getLocale());
@endphp

<x-site.layout :title="$title.' · '.config('app.name')" :$languages>
    <div class="mx-auto max-w-2xl px-5 pt-10">
        @if (session('taken'))
            <x-site.notice class="mb-8">{{ __('That time is no longer free. Please choose another one.') }}</x-site.notice>
        @endif

        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ $title }}</h1>

        @if ($start)
            <x-site.appointment :service="$appointment->service" :practitioner="$appointment->practitioner" :$start :minutes="$appointment->minutes()" :price="$appointment->price" class="mt-6">
                <a href="{{ $address }}" class="mt-3 flex min-h-11 w-fit items-center font-medium text-teal-strong underline underline-offset-4">{{ __('Choose another time') }}</a>
            </x-site.appointment>
        @endif

        <p class="mt-6 text-lg">{{ __('Now it is on :moment.', ['moment' => App\Support\PracticeClock::words($appointment->starts_at)]) }}</p>

        @if ($start)
            <form method="post" action="{{ App\Support\AppointmentLink::to('show', $appointment, app()->getLocale()) }}" class="mt-6">
                @csrf
                @method('put')
                <input type="hidden" name="start" value="{{ request()->query('start') }}">
                <button class="min-h-14 w-full rounded-xl bg-linear-to-r from-teal to-mint px-6 text-lg font-semibold">{{ __('Yes, move it') }}</button>
            </form>
        @else
            {{-- Not why: whoever has the link would learn how old they are. --}}
            @if ($appointment->lacksGuardianOn(App\Support\PracticeClock::now()->toDateString()))
                <p class="mt-4">{{ __('For an earlier day, please call or send a message.') }}</p>
            @endif
            <x-site.times :$days :address="fn (string $start) => $address.'&start='.$start" />
        @endif

        <x-site.contact />
    </div>
</x-site.layout>
