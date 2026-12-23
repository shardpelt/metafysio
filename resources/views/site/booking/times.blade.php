<x-site.layout :title="__('Choose a time').' · '.config('app.name')" :$languages>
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

        @if ($practitioners->count() > 1)
            <h2 id="who" class="mt-6 font-semibold">{{ __('With whom?') }}</h2>
            <nav aria-labelledby="who" class="mt-2 flex flex-wrap gap-2">
                @foreach ([null, ...$practitioners] as $practitioner)
                    <a
                        href="{{ route('booking.services.show', ['service' => $service, 'practitioner' => $practitioner]) }}"
                        @if ($practitioner?->id === $chosen?->id) aria-current="true" @endif
                        class="flex min-h-12 items-center rounded-xl border border-muted-foreground bg-card px-4 font-semibold aria-[current]:border-primary aria-[current]:bg-primary aria-[current]:text-primary-foreground"
                    >{{ $practitioner->name ?? __('Doesn’t matter') }}</a>
                @endforeach
            </nav>
        @endif

        <x-site.times :$days :address="fn (string $start) => route('booking.appointments.create', ['service' => $service, 'start' => $start, 'practitioner' => $chosen])" />

        <x-site.contact />
    </div>
</x-site.layout>
