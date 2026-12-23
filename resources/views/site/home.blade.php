<x-site.layout :title="config('app.name').' · '.__('Physiotherapy in Aruba')" :description="$texts['home.introduction']">
    <div class="mx-auto max-w-5xl px-5">
        <section class="grid items-center gap-10 py-12 md:grid-cols-[3fr_2fr] md:py-20">
            <div>
                <p class="text-xs font-semibold tracking-widest text-muted-foreground uppercase">{{ __('Physiotherapy in Aruba') }}</p>
                <h1 class="mt-5 text-[clamp(2.9rem,13vw,5.25rem)] leading-[.95] font-black tracking-tighter uppercase">
                    {{ $texts['home.headline'] }}
                    <span class="block w-fit bg-linear-to-r from-teal-strong to-mint-strong bg-clip-text text-transparent">{{ $texts['home.headline_end'] }}</span>
                </h1>
                <p class="mt-5 max-w-[36ch] text-lg text-muted-foreground">{{ $texts['home.introduction'] }}</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <x-site.book-button class="flex bg-primary text-primary-foreground" />
                    @if ($services->isNotEmpty())
                        <a href="#services" class="flex min-h-12 items-center rounded-xl border border-foreground px-6 font-semibold">{{ __('Services and prices') }}</a>
                    @endif
                </div>
            </div>
            <img src="/mark.webp" alt="" width="545" height="491" class="mx-auto w-3/4 max-w-xs">
        </section>

        @if ($specialties->isNotEmpty())
            <x-site.section id="specialties" :title="__('What we treat')">
                <ul class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($specialties as $specialty)
                        <li class="grid">
                            <a href="{{ route('site.specialties.show', $specialty) }}" class="rounded-2xl border bg-card p-6 hover:border-foreground">
                                <h3 class="text-xl font-semibold tracking-tight">{{ $specialty->name }}</h3>
                                <p class="mt-1 text-muted-foreground">{{ $specialty->summary }}</p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-site.section>
        @endif

        <x-site.steps />

        <x-site.section id="method" :title="$texts['method.title']" class="my-6 rounded-3xl bg-foreground px-6 text-background md:px-12">
            <p class="mt-5 max-w-[60ch] text-lg text-background/75">{{ $texts['method.text'] }}</p>
            <ul class="mt-8 grid gap-6 sm:grid-cols-3">
                @foreach (preg_split('/\s*\R\s*/', trim($texts['method.facts'])) as $fact)
                    <li class="border-t-2 border-teal pt-3 text-background/75">
                        <span class="block text-5xl leading-none font-black tracking-tighter text-background">{{ Str::before($fact, ' ') }}</span>
                        {{ Str::after($fact, ' ') }}
                    </li>
                @endforeach
            </ul>
        </x-site.section>

        @if ($services->isNotEmpty())
            <x-site.section id="services" :title="__('Services and prices')">
                <ul class="mt-6 grid gap-3 md:grid-cols-2">
                    @foreach ($services as $service)
                        <li class="grid"><x-site.service :$service /></li>
                    @endforeach
                </ul>
            </x-site.section>
        @endif

        <x-site.contact />
    </div>

    <x-site.business />
</x-site.layout>
