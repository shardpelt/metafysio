{{-- Every error that fills a page, for visitors and for staff: Laravel's own view of each status extends this one.
     It can't count on a route, a session or the database, because one of those may be what broke. --}}
@use('App\Models\Content\Text')
@use('App\Models\Scheduling\OpeningHour')
@use('App\Support\Languages')

@php
    Languages::switchTo(Languages::of(request()));
    [$texts, $openingHours] = rescue(fn () => [Text::current(), OpeningHour::week()], [null, null], report: false);
    View::share(compact('texts', 'openingHours'));

    $status = $exception->getStatusCode();
    $staff = request()->is('practice*', 'settings*');

    [$title, $text] = match (true) {
        $status === 403 => [__('This link no longer works'), __('A link to an appointment works until the visit starts, and only when it is complete.')],
        $status === 419 => [__('This page was open for too long'), __('Go back, load the page again and fill it in once more.')],
        $status === 429 => [__('Too many tries'), __('Wait a minute and then try again.')],
        $status === 503 => [__('We are working on the site'), __('It will be back in a few minutes.')],
        $status >= 500 => [__('Something went wrong here'), __('It is not your fault. Please try again in a moment.')],
        default => [__('This page does not exist'), __('Perhaps the address is old, or there is a typo in it.')],
    };

    $languages = Arr::map(config('practice.locales'), fn (string $language, string $code) => route('site.home', ['locale' => $code]));
@endphp

<x-site.layout :title="$title.' · '.config('app.name')" :$languages :bar="false">
    <div class="mx-auto max-w-2xl px-5 pt-10">
        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ $title }}</h1>
        <p class="mt-4 text-lg">{{ $text }}</p>

        <div class="mt-7 flex flex-wrap gap-3 font-semibold">
            {{-- After a form that failed this address is no page: people go back, where what they typed still is. --}}
            @if ($status >= 500 && request()->isMethodSafe())
                <a href="{{ request()->fullUrl() }}" class="flex min-h-12 items-center rounded-xl bg-primary px-6 text-primary-foreground">{{ __('Try again') }}</a>
            @elseif ($staff)
                <a href="{{ route('practice.today') }}" class="flex min-h-12 items-center rounded-xl bg-primary px-6 text-primary-foreground">{{ __('Back to the practice') }}</a>
            @else
                @if ($texts)
                    <x-site.book-button class="flex bg-primary text-primary-foreground" />
                @endif
                <a href="{{ route('site.home') }}" class="flex min-h-12 items-center rounded-xl border border-foreground px-6">{{ __('To the home page') }}</a>
            @endif
        </div>

        @if ($texts && ! $staff)
            <x-site.contact />
        @endif
    </div>
</x-site.layout>
