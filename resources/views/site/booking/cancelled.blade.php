<x-site.layout :title="__('Your appointment is cancelled').' · '.config('app.name')" :$languages>
    <div class="mx-auto max-w-2xl px-5 pt-10">
        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('Your appointment is cancelled') }}</h1>
        <p class="mt-4 text-lg">{{ __('It was on :moment. You don’t have to do anything else.', ['moment' => App\Support\PracticeClock::words($appointment->starts_at)]) }}</p>
        <x-site.book-button class="mt-7 inline-flex bg-primary text-primary-foreground" />

        <x-site.contact />
    </div>
</x-site.layout>
