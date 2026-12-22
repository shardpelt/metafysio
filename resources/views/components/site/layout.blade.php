@props(['title', 'description'])

{{-- Every public page. No JavaScript: people arrive from an ad, often inside the Facebook app on a slow connection. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ $title }}</title>
        <meta name="description" content="{{ $description }}">
        @unless (app()->isProduction())
            <meta name="robots" content="noindex">
        @endunless

        @foreach (config('practice.locales') as $code => $language)
            <link rel="alternate" hreflang="{{ $code }}" href="{{ route(Route::currentRouteName(), [...Route::current()->parameters(), 'locale' => $code]) }}">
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
                    <img src="/mark.svg" alt="" width="36" height="36">
                    <x-site.wordmark />
                </a>
                <nav aria-label="{{ __('Language') }}" class="ml-auto flex">
                    @foreach (config('practice.locales') as $code => $language)
                        <a
                            href="{{ route(Route::currentRouteName(), [...Route::current()->parameters(), 'locale' => $code]) }}"
                            lang="{{ $code }}"
                            hreflang="{{ $code }}"
                            aria-label="{{ $language }}"
                            @if ($code === app()->getLocale()) aria-current="true" @endif
                            class="flex min-h-11 min-w-11 items-center justify-center text-sm font-semibold text-muted-foreground uppercase aria-[current]:text-foreground aria-[current]:underline aria-[current]:underline-offset-4"
                        >{{ $code }}</a>
                    @endforeach
                </nav>
                <x-site.book-button class="hidden bg-primary text-primary-foreground md:flex" />
            </div>
        </header>

        <main>{{ $slot }}</main>

        {{-- Room below it on a phone, for the bar. --}}
        <footer class="mx-auto max-w-5xl px-5 pt-10 pb-32 text-sm text-muted-foreground md:pb-10">
            © {{ now()->year }} {{ config('app.name') }} · Aruba
            <span lang="pap" class="block">Bon bini. Bon kuido.</span>
        </footer>

        <x-site.bar />
    </body>
</html>
