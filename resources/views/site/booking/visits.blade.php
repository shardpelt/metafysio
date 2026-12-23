{{-- Everyone who was booked with one email address, so it says for whom each one is. Only the first name: an address
     with a typo in it can be someone else's. --}}
@use(App\Support\AppointmentLink)
@use(App\Support\PracticeClock)

<x-site.layout :title="__('Your visits').' · '.config('app.name')">
    <div class="mx-auto max-w-2xl px-5 pt-10">
        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('Your visits') }}</h1>

        @if ($coming->isEmpty() && $earlier->isEmpty())
            <p class="mt-4 text-lg">{{ __('There is nothing here at the moment.') }}</p>
        @endif

        @foreach ([[__('Coming'), $coming], [__('Earlier'), $earlier]] as [$title, $appointments])
            @if ($appointments->isNotEmpty())
                <h2 class="mt-10 text-2xl font-black tracking-tight">{{ $title }}</h2>
                <ul class="mt-4 grid gap-3">
                    @foreach ($appointments as $appointment)
                        <li class="rounded-2xl border bg-card p-5">
                            <p class="text-lg font-semibold">{{ Str::ucfirst(PracticeClock::words($appointment->starts_at)) }}</p>
                            <p class="text-muted-foreground">
                                {{ Str::before($appointment->name, ' ') }} · {{ $appointment->service->name }} · {{ __('With :name', ['name' => $appointment->practitioner->name]) }}
                            </p>
                            @if ($appointment->starts_at->isFuture())
                                <a href="{{ AppointmentLink::to('show', $appointment, app()->getLocale()) }}" class="mt-4 flex min-h-12 items-center justify-center rounded-xl bg-primary px-6 font-semibold text-primary-foreground">{{ $appointment->isChangeable() ? __('See, move or cancel') : __('See your appointment') }}</a>
                            @elseif ($appointment->service->is_published)
                                <a href="{{ route('booking.services.show', ['service' => $appointment->service, 'practitioner' => $appointment->practitioner_id]) }}" class="mt-4 flex min-h-12 items-center justify-center rounded-xl border border-foreground px-6 font-semibold">{{ __('Book this again') }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        @endforeach

        <x-site.book-button class="mt-10 flex justify-center bg-primary text-primary-foreground" />
        <form method="post" action="{{ route('booking.visits.logout') }}" class="mt-3">
            @csrf
            @method('delete')
            <button class="min-h-12 w-full rounded-xl border border-foreground px-6 font-semibold">{{ __('Log out') }}</button>
        </form>

        <x-site.contact />
    </div>
</x-site.layout>
