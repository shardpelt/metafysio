{{-- Placeholder texts from the first mockup (docs/design/README.md); the practice will write its own. --}}
<x-site.layout
    :title="config('app.name').' · '.__('Physiotherapy in Aruba')"
    :description="__('Mind, spine and movement, treated as one system. Modern physiotherapy in Aruba.')"
>
    <div class="mx-auto max-w-5xl px-5">
        <section class="grid items-center gap-10 py-12 md:grid-cols-[3fr_2fr] md:py-20">
            <div>
                <p class="text-xs font-semibold tracking-widest text-muted-foreground uppercase">{{ __('Physiotherapy in Aruba') }}</p>
                <h1 class="mt-5 text-[clamp(2.9rem,13vw,5.25rem)] leading-[.95] font-black tracking-tighter uppercase">
                    {{ __('Move beyond') }}
                    <span class="block w-fit bg-linear-to-r from-teal-strong to-mint-strong bg-clip-text text-transparent">{{ __('pain.') }}</span>
                </h1>
                <p class="mt-5 max-w-[36ch] text-lg text-muted-foreground">
                    {{ __('Mind, spine and movement, treated as one system. Modern physiotherapy in Aruba.') }}
                </p>
            </div>
            <img src="/mark.svg" alt="" width="300" height="300" class="mx-auto w-3/4 max-w-xs">
        </section>

        @if ($services->isNotEmpty())
            <section aria-labelledby="services" class="py-10">
                <h2 id="services" class="text-3xl font-black tracking-tight uppercase md:text-4xl">{{ __('Treatments') }}</h2>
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
            </section>
        @endif
    </div>
</x-site.layout>
