{{-- The free times, to choose one. A choice is a link, so it works without a script; "address" makes it from a start. --}}
@props(['days', 'address'])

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
                        <li><a href="{{ $address($start->format('Y-m-d\TH:i')) }}" class="flex min-h-12 items-center justify-center rounded-xl border border-muted-foreground font-semibold hover:bg-primary hover:text-primary-foreground">{{ $start->isoFormat('LT') }}</a></li>
                    @endforeach
                </ul>
            </details>
        @endforeach
    </div>
@endif
