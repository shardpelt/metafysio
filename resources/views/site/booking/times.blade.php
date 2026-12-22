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

        @if ($days === [])
            <p class="mt-6 text-lg">{{ __('There is no free time in the coming weeks. Please call or send a message.') }}</p>
        @else
            <p class="mt-4 text-muted-foreground">{{ __('Tap a day to see its free times. They are in Aruba time.') }}</p>
            <div class="mt-4 divide-y rounded-2xl border bg-card">
                @foreach ($days as $starts)
                    <details name="day" @if ($loop->first) open @endif>
                        <summary class="cursor-pointer px-5 py-4 text-lg font-semibold">{{ Str::ucfirst(App\Support\PracticeClock::local($starts[0])->isoFormat('dddd D MMMM')) }}</summary>
                        <ul class="grid grid-cols-3 gap-2 px-5 pb-5 sm:grid-cols-5">
                            @foreach ($starts as $start)
                                @php($start = App\Support\PracticeClock::local($start))
                                <li><a href="{{ route('booking.appointments.create', ['service' => $service, 'start' => $start->format('Y-m-d\TH:i')]) }}" class="flex min-h-12 items-center justify-center rounded-xl border border-muted-foreground font-semibold hover:bg-primary hover:text-primary-foreground">{{ $start->isoFormat('LT') }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                @endforeach
            </div>
        @endif

        <x-site.contact />
    </div>
</x-site.layout>
