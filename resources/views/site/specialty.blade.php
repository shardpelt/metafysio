{{-- Where an ad lands, so it stands on its own: the problem, what it costs, Book, and where to find us. --}}
<x-site.layout :title="$specialty->name.' · '.config('app.name')" :description="$specialty->summary">
    <div class="mx-auto max-w-5xl px-5">
        <section class="grid gap-x-12 gap-y-8 py-10 md:grid-cols-[3fr_2fr] md:py-16">
            <div>
                <p class="text-xs font-semibold tracking-widest text-muted-foreground uppercase">{{ __('Physiotherapy in Aruba') }}</p>
                <h1 class="mt-5 text-[clamp(2.4rem,10vw,4.25rem)] leading-[.95] font-black tracking-tighter text-balance uppercase">{{ $specialty->name }}</h1>
                <p class="mt-5 max-w-[46ch] text-lg text-muted-foreground">{{ $specialty->summary }}</p>
            </div>

            @if ($specialty->service?->is_published)
                <x-site.service :service="$specialty->service">
                    <x-site.book-button :service="$specialty->service" class="mt-5 flex bg-primary text-primary-foreground" />
                </x-site.service>
            @else
                <x-site.book-button class="flex w-fit bg-primary text-primary-foreground" />
            @endif
        </section>

        @if (filled($specialty->body))
            <div class="max-w-[65ch] space-y-4 pb-6 text-lg">
                @foreach (preg_split('/\R{2,}/', trim($specialty->body)) as $paragraph)
                    <p class="whitespace-pre-line">{{ $paragraph }}</p>
                @endforeach
            </div>
        @endif

        <x-site.steps />
        <x-site.contact />
    </div>
</x-site.layout>
