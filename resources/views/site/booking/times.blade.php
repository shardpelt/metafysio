<x-site.layout :title="__('Choose a time').' · '.config('app.name')">
    <div class="mx-auto max-w-2xl px-5 pt-10">
        @if (session('taken'))
            <x-site.notice class="mb-8">{{ __('That time is no longer free. Please choose another one.') }}</x-site.notice>
        @endif

        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('Choose a time') }}</h1>
        <p class="mt-4 text-lg">
            <span class="font-semibold">{{ $service->name }}</span>
            · {{ __(':minutes min', ['minutes' => $service->minutes]) }}
            @if ($service->price !== null)
                · {{ Number::currency($service->price) }}
            @endif
        </p>
        <a href="{{ route('booking.services.index') }}" class="flex min-h-11 w-fit items-center font-medium text-teal-strong underline underline-offset-4">{{ __('Choose something else') }}</a>

        <x-site.times :$days :address="fn (string $start) => route('booking.appointments.create', ['service' => $service, 'start' => $start])" />

        <x-site.contact />
    </div>
</x-site.layout>
