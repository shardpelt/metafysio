@props(['services'])

<x-site.section id="services" :title="__('Services and prices')">
    <ul class="mt-6 grid gap-3 md:grid-cols-2">
        @foreach ($services as $service)
            <li class="rounded-2xl border bg-card p-6">
                <h3 class="text-xl font-semibold tracking-tight">{{ $service->name }}</h3>
                <p class="mt-1 text-muted-foreground">{{ $service->description }}</p>
                <p class="mt-4 text-sm font-semibold">
                    {{ __(':minutes min', ['minutes' => $service->minutes]) }}
                    @if ($service->price !== null)
                        · {{ Number::currency($service->price) }}
                    @endif
                </p>
            </li>
        @endforeach
    </ul>
</x-site.section>
