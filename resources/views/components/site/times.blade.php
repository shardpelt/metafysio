{{-- The free times that FindFreeSlots found, to choose one. A choice is a link, so it works without a script; "address" makes it from a start. --}}
@props(['days', 'address'])

@if ($days === [])
    <p class="mt-6 text-lg">{{ __('There is no free time in the coming weeks. Please call or send a message.') }}</p>
@else
    <p class="mt-4 text-muted-foreground">{{ __('Tap a day to see its free times. They are in Aruba time.') }}</p>
    <div class="mt-4 divide-y rounded-2xl border bg-card">
        @foreach ($days as $day => $starts)
            <details name="day" @if ($loop->first) open @endif>
                <summary class="cursor-pointer px-5 py-4 text-lg font-semibold">{{ Str::ucfirst(Illuminate\Support\Facades\Date::parse($day)->isoFormat('dddd D MMMM')) }}</summary>
                <ul class="grid grid-cols-3 gap-2 px-5 pb-5 sm:grid-cols-5">
                    @foreach (array_keys($starts) as $start)
                        <li><a href="{{ $address($start) }}" class="flex min-h-12 items-center justify-center rounded-xl border border-muted-foreground font-semibold hover:bg-primary hover:text-primary-foreground">{{ Illuminate\Support\Facades\Date::parse($start)->isoFormat('LT') }}</a></li>
                    @endforeach
                </ul>
            </details>
        @endforeach
    </div>
@endif
