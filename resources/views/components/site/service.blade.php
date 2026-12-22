@props(['service'])

<div class="rounded-2xl border bg-card p-6">
    <p class="text-xl font-semibold tracking-tight">{{ $service->name }}</p>
    <p class="mt-1 text-muted-foreground">{{ $service->description }}</p>
    <p class="mt-4 text-sm font-semibold">
        {{ __(':minutes min', ['minutes' => $service->minutes]) }}
        @if ($service->price !== null)
            · {{ Number::currency($service->price) }}
        @endif
    </p>
    {{ $slot }}
</div>
