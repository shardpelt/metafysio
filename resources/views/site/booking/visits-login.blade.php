<x-site.layout :title="__('Your visits').' · '.config('app.name')" :$languages>
    <div class="mx-auto max-w-2xl px-5 pt-10">
        <h1 class="text-4xl leading-none font-black tracking-tight text-balance uppercase">{{ __('Your visits') }}</h1>

        <form method="post" action="{{ $languages[app()->getLocale()] }}" class="mt-8">
            @csrf
            <button class="min-h-14 w-full rounded-xl bg-linear-to-r from-teal to-mint px-6 text-lg font-semibold">{{ __('See your visits') }}</button>
        </form>
    </div>
</x-site.layout>
