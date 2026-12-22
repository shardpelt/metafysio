{{-- What was chosen or booked, and where to be. Nothing about who comes. --}}
@props(['service', 'start', 'minutes', 'price'])

@php($start = App\Support\PracticeClock::local($start))

<div {{ $attributes->class('rounded-2xl border bg-card p-6') }}>
    <p class="text-2xl leading-tight font-black tracking-tight">
        {{ Str::ucfirst($start->isoFormat('dddd D MMMM')) }}
        <span class="block">{{ $start->isoFormat('LT') }} <span class="text-sm font-normal tracking-normal text-muted-foreground">{{ __('Aruba time') }}</span></span>
    </p>
    <p class="mt-4 font-semibold">{{ $service->name }}</p>
    <p class="text-muted-foreground">
        {{ __(':minutes min', ['minutes' => $minutes]) }}
        @if ($price !== null)
            · {{ __('about :price', ['price' => Number::currency($price)]) }}
        @endif
    </p>
    @if (filled($texts['contact.address']))
        <p class="mt-4 whitespace-pre-line text-muted-foreground">{{ $texts['contact.address'] }}</p>
    @endif
    {{ $slot }}
</div>
