{{-- Book in reach, in the header and in the bar: on the site, but not while booking, where a Book button next to the
     form's own would throw away what was typed. --}}
@props(['title', 'description' => null, 'languages' => null, 'bar' => Route::is('site.*')])

@php
    // This page in every language. One whose address holds more than its route's parameters brings its own list.
    $languages ??= Arr::map(config('practice.locales'), fn (string $language, string $code) => route(
        Route::currentRouteName(), [...Route::current()->parameters(), 'locale' => $code],
    ));
@endphp

{{-- Every public page. No JavaScript: people arrive from an ad, often inside the Facebook app on a slow connection. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ $title }}</title>
        @if ($description)
            <meta name="description" content="{{ $description }}">
        @endif
        {{-- Of booking, only the first page is one to find: the others change by the hour. --}}
        @if (app()->isProduction() && Route::is('site.*', 'booking.services.index'))
            {{-- Without the code of a campaign, or each ad would be a page of its own. --}}
            <link rel="canonical" href="{{ url()->current() }}">
        @else
            <meta name="robots" content="noindex">
        @endif

        {{-- What WhatsApp and Facebook show when someone shares the page. --}}
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ $title }}">
        @if ($description)
            <meta property="og:description" content="{{ $description }}">
        @endif
        <meta property="og:image" content="{{ asset('share.jpg') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">

        @foreach ($languages as $code => $address)
            <link rel="alternate" hreflang="{{ $code }}" href="{{ $address }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ route('home') }}">

        <x-icons />
        @fonts
        @vite('resources/css/app.css')
    </head>
    <body class="pr-[env(safe-area-inset-right)] pl-[env(safe-area-inset-left)] font-sans antialiased">
        <header class="border-b">
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-5 py-3">
                <a href="{{ route('site.home') }}" class="flex min-h-11 items-center gap-2 text-xl font-black tracking-tight" translate="no">
                    <img src="/mark.webp" alt="" width="40" height="36" class="max-[359px]:hidden">
                    <img src="/wordmark.webp" alt="{{ config('app.name') }}" width="129" height="16">
                </a>
                {{-- "en" is a word in Papiamento: a browser that translates the page would change it. --}}
                <nav aria-label="{{ __('Language') }}" class="ml-auto flex" translate="no">
                    @foreach (config('practice.locales') as $code => $language)
                        <a
                            href="{{ $languages[$code] }}"
                            lang="{{ $code }}"
                            hreflang="{{ $code }}"
                            aria-label="{{ $language }}"
                            @if ($code === app()->getLocale()) aria-current="true" @endif
                            class="flex min-h-11 min-w-11 items-center justify-center text-sm font-semibold text-muted-foreground uppercase aria-[current]:text-foreground aria-[current]:underline aria-[current]:underline-offset-4"
                        >{{ $code }}</a>
                    @endforeach
                </nav>
                @if ($bar)
                    <x-site.book-button class="hidden bg-primary text-primary-foreground md:flex" />
                @endif
            </div>
        </header>

        <main>{{ $slot }}</main>

        {{-- Room below it on a phone, for the bar. --}}
        <footer class="mx-auto max-w-5xl px-5 pt-10 pb-32 text-sm text-muted-foreground md:pb-10">
            © {{ now()->year }} {{ config('app.name') }} · Aruba
            <span lang="pap" class="block">Bon bini. Bon cuido.</span>
            @if (config('practice.booking.open'))
                <a href="{{ route('booking.visits.index') }}" class="inline-flex min-h-11 items-center underline underline-offset-4">{{ __('Your visits') }}</a>
            @endif
        </footer>

        @if ($bar)
            <x-site.bar />
        @endif
    </body>
</html>
